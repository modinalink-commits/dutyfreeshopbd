<?php
namespace App\Http\Controllers;

/** 24/7 shop live stream (YouTube pilot, 4 Dec 2026). Step 1: read-only check of what the server can do (video tools, Bangla text, CPU). Admin only; runs fixed commands, takes no input. */
class LiveStreamController extends Controller {
  private function guard(): void { abort_unless(in_array(optional(auth()->user())->role, ['super', 'admin'], true), 403); }

  public function diag() {
    $this->guard();
    $run = function (string $cmd): string { if (!function_exists('exec')) return 'exec disabled'; $o = []; @exec($cmd . ' 2>&1', $o); return trim(implode("\n", array_slice($o, 0, 12))); };
    $mem = @file_get_contents('/proc/meminfo') ?: '';
    preg_match('/MemTotal:\s+(\d+)/', $mem, $t); preg_match('/MemAvailable:\s+(\d+)/', $mem, $a);
    return response()->json([
      'ffmpeg' => $run('command -v ffmpeg && ffmpeg -hide_banner -version | head -1'),
      'ffmpeg_libs' => $run("ffmpeg -hide_banner -buildconf | grep -E -o 'enable-(libharfbuzz|libfreetype|libfontconfig|libfribidi|libx264|libfdk-aac|openssl|gnutls|librtmp)' | sort -u | tr '\\n' ' '"),
      'drawtext' => $run("ffmpeg -hide_banner -filters | grep -E ' drawtext ' | head -1"),
      'bangla_fonts' => $run("fc-list :lang=bn family 2>/dev/null | head -5"),
      'chromium' => $run('command -v chromium || command -v chromium-browser || command -v google-chrome || echo none'),
      'cpu' => $run('nproc'), 'load' => @file_get_contents('/proc/loadavg') ?: '',
      'mem_total_mb' => isset($t[1]) ? (int)($t[1] / 1024) : null, 'mem_free_mb' => isset($a[1]) ? (int)($a[1] / 1024) : null,
      'disk_free_gb' => round(@disk_free_space(storage_path()) / 1073741824, 1),
      'php' => PHP_VERSION, 'user' => $run('id -un'),
    ]);
  }
}
