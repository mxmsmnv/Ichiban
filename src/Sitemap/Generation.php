<?php

/** Durable, short sitemap steps shared by the admin, CLI and LazyCron. */
trait IchibanSitemapGeneration {

	protected int $batchCursor = 0;
	protected int $batchProcessed = 0;
	protected float $batchStarted = 0;

	protected function generationPath(): string {
		return $this->getLockPath() . '.json';
	}

	public function getGeneration(): array {
		$path = $this->generationPath();
		if (!is_file($path)) return [];
		$state = json_decode((string)file_get_contents($path), true);
		if (!is_array($state)) throw new \RuntimeException('Invalid saved sitemap generation state.');
		return $state;
	}

	protected function saveGeneration(array $state): void {
		$path = $this->generationPath();
		$tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
		try {
			if (file_put_contents($tmp, json_encode($state, JSON_THROW_ON_ERROR), LOCK_EX) === false
				|| !rename($tmp, $path)) throw new \RuntimeException('Cannot save sitemap generation checkpoint.');
		} finally {
			if (is_file($tmp)) unlink($tmp);
		}
	}

	protected function generationLock(callable $operation): array {
		$handle = fopen($this->getLockPath() . '.guard', 'c+');
		if (!$handle) throw new \RuntimeException('Cannot open sitemap generation lock.');
		try {
			if (!flock($handle, LOCK_EX | LOCK_NB)) return ['error' => 'A sitemap batch is already running. Retry shortly.'];
			try { return $operation(); } finally { flock($handle, LOCK_UN); }
		} finally { fclose($handle); }
	}

	protected function generationJournal(array $state): string {
		if (!preg_match('/^[a-f0-9]{32}$/D', (string)($state['id'] ?? ''))) throw new \RuntimeException('Invalid sitemap job identifier.');
		return $this->getLockPath() . '.' . $state['id'] . '.jsonl';
	}

	protected function generationSettingsHash(): string {
		return hash('sha256', json_encode($this->loadSettings(), JSON_THROW_ON_ERROR));
	}

	public function startGeneration(): array {
		return $this->generationLock(function(): array {
			$old = $this->getGeneration();
			if (($old['status'] ?? '') === 'running') return $old;
			$state = [
				'id' => bin2hex(random_bytes(16)), 'status' => 'running', 'cursor' => 0,
				'processed' => 0, 'urls' => 0, 'bytes' => 0, 'started' => microtime(true),
				'total' => (int)$this->wire('pages')->count($this->collectionSelector()),
				'settings_hash' => $this->generationSettingsHash(),
				'change_marker' => $this->wire('cache')->get('Ichiban_sitemap_needs_regen'),
			];
			$this->saveGeneration($state);
			if ($old && is_file($this->generationJournal($old))) unlink($this->generationJournal($old));
			return $state;
		});
	}

	public function runGenerationBatch(string $id, int $limit = 75): array {
		return $this->generationLock(function() use ($id, $limit): array {
			$state = $this->getGeneration();
			if (!$state || !hash_equals((string)$state['id'], $id)) throw new \RuntimeException('Sitemap generation was replaced. Reload its status.');
			if ($state['status'] !== 'running') return $state;
			try {
				if ($state['settings_hash'] !== $this->generationSettingsHash()) throw new \RuntimeException('Sitemap settings changed. Start a new generation.');
				$this->batchStarted = microtime(true);
				$this->batchCursor = (int)$state['cursor'];
				$this->batchProcessed = 0;
				$entries = $this->collectUrls((int)$state['cursor'], max(1, min(250, $limit)));
				$journal = $this->generationJournal($state);
				$handle = fopen($journal, 'c+b');
				if (!$handle) throw new \RuntimeException('Cannot open sitemap generation journal.');
				try {
					// Discard only uncommitted journal bytes left by an interrupted step.
					if (fstat($handle)['size'] < (int)$state['bytes']) throw new \RuntimeException('Saved sitemap journal is incomplete. Start a new generation.');
					if (!ftruncate($handle, (int)$state['bytes']) || fseek($handle, 0, SEEK_END) !== 0) throw new \RuntimeException('Cannot resume sitemap journal.');
					foreach ($entries as $entry) {
						$line = json_encode($entry, JSON_THROW_ON_ERROR) . "\n";
						if (fwrite($handle, $line) !== strlen($line)) throw new \RuntimeException('Cannot write sitemap journal.');
					}
					if (!fflush($handle)) throw new \RuntimeException('Cannot flush sitemap journal.');
					$state['bytes'] = ftell($handle);
				} finally { fclose($handle); }
				$state['cursor'] = $this->batchCursor;
				$state['processed'] += $this->batchProcessed;
				$state['urls'] += count($entries);
				$state['updated'] = time();
				if ($this->batchProcessed === 0) {
					$unique = [];
					$handle = fopen($journal, 'rb');
					if (!$handle) throw new \RuntimeException('Cannot read completed sitemap journal.');
					try {
						while (($line = fgets($handle)) !== false) {
							$entry = json_decode($line, true, 32, JSON_THROW_ON_ERROR);
							$unique[$entry['loc']] = $entry;
						}
					} finally { fclose($handle); }
					foreach ($this->customUrls((string)$this->setting('custom_urls')) as $custom) {
						$custom['template'] = 'custom';
						$custom['lastmod'] = $custom['lastmod'] ?? null;
						$custom['changefreq'] = $custom['changefreq'] ?? $this->setting('default_changefreq');
						$custom['priority'] = number_format((float)($custom['priority'] ?? $this->setting('default_priority')), 1);
						$unique[$custom['loc']] = $custom;
					}
					$files = $this->publishGeneration(array_values($unique), $state);
					$state['urls'] = count($unique);
					$state['files'] = count($files);
					$state['time'] = round(microtime(true) - $state['started'], 3);
					$state['status'] = 'complete';
					$this->wire('cache')->save('Ichiban_sitemap_last_generated', time(), \ProcessWire\WireCache::expireNever);
					if ($state['change_marker'] === $this->wire('cache')->get('Ichiban_sitemap_needs_regen')) {
						$this->wire('cache')->save('Ichiban_sitemap_needs_regen', false, \ProcessWire\WireCache::expireNever);
					}
					$this->wire('log')->save('ichiban', "Sitemap generated: {$state['files']} files, {$state['urls']} URLs in {$state['time']}s");
				}
				$this->saveGeneration($state);
				if ($state['status'] === 'complete') unlink($journal);
				return $state;
			} catch (\Throwable $error) {
				$state['status'] = 'failed';
				$state['error'] = $error->getMessage();
				$this->saveGeneration($state);
				$this->wire('log')->save('ichiban', 'Sitemap generation failed: ' . $error->getMessage());
				throw $error;
			}
		});
	}

	protected function publishGeneration(array $entries, array $state): array {
		$dir = $this->ensureSitemapDir();
		$stage = $dir . '/.ichiban-' . $state['id'];
		if (!is_dir($stage) && !mkdir($stage, 0700)) throw new \RuntimeException('Cannot stage sitemap files.');
		try {
			$files = $this->writeFiles($stage, $entries);
			$previousErrors = libxml_use_internal_errors(true);
			try {
				foreach (array_unique(array_merge($files, ['sitemap.xml'])) as $file) {
					if (simplexml_load_file($stage . '/' . $file, \SimpleXMLElement::class, LIBXML_NONET) === false) {
						throw new \RuntimeException('Invalid staged sitemap XML; previous files were preserved.');
					}
				}
			} finally {
				libxml_clear_errors();
				libxml_use_internal_errors($previousErrors);
			}
			// Publish complete XML files atomically, and switch the index last.
			foreach (array_merge(array_diff($files, ['sitemap.xml']), ['sitemap.xml']) as $file) {
				if (!rename($stage . '/' . $file, $dir . '/' . $file)) throw new \RuntimeException('Cannot publish sitemap file.');
			}
			$this->cleanupOldFiles($dir, $files);
			return $files;
		} finally {
			foreach (glob($stage . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
			if (is_dir($stage)) rmdir($stage);
		}
	}

	protected function generateJobToCompletion(): array {
		$state = $this->startGeneration();
		while (!isset($state['error']) && $state['status'] === 'running') {
			$state = $this->runGenerationBatch($state['id'], 250);
		}
		return $state;
	}

	/** Cheap when current; suitable for a server cron independent of traffic. */
	public function maintain(): array {
		if (!$this->setting('enabled') || !$this->setting('auto_regenerate')) return ['status' => 'disabled', 'skipped' => true];
		$state = $this->getGeneration();
		$last = (int)$this->wire('cache')->get('Ichiban_sitemap_last_generated');
		$due = !$last || time() - $last >= (int)$this->setting('regenerate_interval');
		if (($state['status'] ?? '') !== 'running' && !$due && !$this->wire('cache')->get('Ichiban_sitemap_needs_regen')) {
			return ['status' => 'current', 'skipped' => true];
		}
		return $this->generateJobToCompletion();
	}
}
