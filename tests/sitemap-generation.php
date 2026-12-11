<?php
namespace ProcessWire { class WireCache { const expireNever = 0; } }
namespace {
require dirname(__DIR__) . '/src/Sitemap/Sitemap.php';

function check(bool $ok, string $why): void {
    if (!$ok) throw new RuntimeException($why);
}
class JobCache {
    public array $items = [];
    public function get($key) { return $this->items[$key] ?? false; }
    public function save($key, $value, $expires) { $this->items[$key] = $value; }
}
class JobPages { public function count($selector) { return 3; } }
class JobFiles { public function mkdir($path, $recursive) { return mkdir($path, 0755, $recursive); } }
class JobLog { public function save($name, $message) {} }
class JobSite {
    public array $settings = [];
    public array $services;
    public function __construct(string $root) {
        $this->services = ['cache' => new JobCache(), 'pages' => new JobPages(),
            'config' => (object)['paths' => (object)['root' => $root . '/', 'cache' => $root . '/cache/']],
            'files' => new JobFiles(), 'log' => new JobLog()];
    }
    public function get($key) { return $this->settings[$key] ?? null; }
    public function wire($name) { return $this->services[$name]; }
    public function siteUrl() { return 'https://example.com'; }
}
class JobSitemap extends IchibanSitemap {
    public bool $fail = false;
    public bool $invalidXml = false;
    protected function writeFiles(string $dir, array $urls): array {
        $files = parent::writeFiles($dir, $urls);
        if ($this->invalidXml) file_put_contents($dir . "/sitemap.xml", "<broken>");
        return $files;
    }
    protected function collectUrls(int $afterId = 0, int $limit = 75): array {
        if ($this->fail) throw new RuntimeException('Simulated source failure');
        $out = [];
        foreach ([1, 3, 7] as $id) {
            if ($id <= $afterId) continue;
            if ($this->batchProcessed >= $limit) break;
            $this->batchCursor = $id;
            $this->batchProcessed++;
            if ($id !== 3) $out[] = ['loc' => "https://example.com/jobs/$id/", 'template' => 'job-listing'];
        }
        return $out;
    }
    public function journal(array $job): string { return $this->generationJournal($job); }
    public function guard(): string { return $this->getLockPath() . '.guard'; }
}

$root = sys_get_temp_dir() . '/ichiban-sitemap-test-' . bin2hex(random_bytes(8));
mkdir($root); mkdir($root . '/cache'); mkdir($root . '/sitemaps');
$old = '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/old/</loc></url></urlset>';
file_put_contents($root . '/sitemaps/sitemap.xml', $old);
$site = new JobSite($root);
try {
    $service = new JobSitemap($site);
    $job = $service->startGeneration();
    $again = (new JobSitemap($site))->startGeneration();
    check($again['id'] === $job['id'], 'Concurrent starts must resume the same generation');
    $handle = fopen($service->guard(), 'c+');
    check(flock($handle, LOCK_EX | LOCK_NB), 'Acquire independent worker lock');
    check(isset((new JobSitemap($site))->runGenerationBatch($job['id'])['error']), 'Another worker must not enter');
    flock($handle, LOCK_UN); fclose($handle);
    $job = $service->runGenerationBatch($job['id'], 2);
    check($job['processed'] === 2 && $job['cursor'] === 3 && $job['urls'] === 1, 'Bounded cursor must advance past excluded pages');
    check(file_get_contents($root . '/sitemaps/sitemap.xml') === $old, 'Partial runs must keep the previous public XML');
    file_put_contents($service->journal($job), "{\"loc\":\"https://example.com/uncommitted/\"}\n", FILE_APPEND);
    $site->services['cache']->save('Ichiban_sitemap_needs_regen', 'new-change', 0);
    $service = new JobSitemap($site);
    $job = $service->runGenerationBatch($job['id'], 2);
    check($job['cursor'] === 7 && $job['status'] === 'running', 'Fresh request must resume its saved cursor');
    $job = $service->runGenerationBatch($job['id'], 2);
    check($job['status'] === 'complete' && $job['urls'] === 2, 'Final generation must contain only committed eligible URLs');
    $xml = file_get_contents($root . '/sitemaps/sitemap-job-listing.xml');
    check(str_contains($xml, '/jobs/1/') && str_contains($xml, '/jobs/7/'), 'Eligible entries missing');
    check(!str_contains($xml, 'uncommitted') && !str_contains($xml, '/jobs/3/'), 'Interrupted or excluded entries leaked');
    check(simplexml_load_string($xml) !== false, 'Invalid child XML');
    check(simplexml_load_file($root . '/sitemaps/sitemap.xml') !== false, 'Invalid published index');
    check($site->services['cache']->get('Ichiban_sitemap_needs_regen') === 'new-change', 'Changes during a run must trigger another generation');
    $public = file_get_contents($root . '/sitemaps/sitemap.xml');
    $job = $service->startGeneration(); $service->fail = true;
    try { $service->runGenerationBatch($job['id']); check(false, 'Expected failure'); } catch (RuntimeException $e) {}
    check($service->getGeneration()['status'] === 'failed', 'Failed generation must be observable');
    check(file_get_contents($root . '/sitemaps/sitemap.xml') === $public, 'A failed generation replaced the public index');
    $service->fail = false; $job = $service->startGeneration();
    $site->settings['sitemap_chunk_size'] = 1;
    try { $service->runGenerationBatch($job['id']); check(false, 'Expected settings conflict'); } catch (RuntimeException $e) {}
    check($service->getGeneration()['status'] === 'failed', 'Changed settings must fail closed');
    $result = $service->generate(true);
    check($result['status'] === 'complete' && $result['urls'] === 2, 'CLI must finish/restart the same durable workflow');
    check(is_file($root . '/sitemaps/sitemap-job-listing-2.xml'), 'Chunk size must be respected');
    check($site->services['cache']->get('Ichiban_sitemap_needs_regen') === false, 'Completed unchanged generation must clear the dirty marker');
    check($service->maintain()['status'] === 'current', 'Cron must skip current data');
    $site->settings['sitemap_auto_regenerate'] = 0;
    check($service->maintain()['status'] === 'disabled', 'Cron must respect disabled auto generation');
    $site->settings['sitemap_auto_regenerate'] = 1;
    $site->services['cache']->save('Ichiban_sitemap_needs_regen', 'later-change', 0);
    check($service->maintain()['status'] === 'complete', 'Cron must rebuild changed data');
    $public = file_get_contents($root . '/sitemaps/sitemap.xml');
    $service->invalidXml = true;
    $thrown = false;
    try { $service->generate(true); } catch (RuntimeException $e) { $thrown = true; }
    check($thrown && $service->getGeneration()['status'] === 'failed', 'Invalid XML must fail before publication');
    check(file_get_contents($root . '/sitemaps/sitemap.xml') === $public, 'Invalid staged XML replaced the public sitemap');
    echo "Sitemap resume, crash recovery, locking, publication and CLI checks passed.\n";
} finally {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $file) $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    rmdir($root);
}
}
