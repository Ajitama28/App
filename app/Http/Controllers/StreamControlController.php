<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class StreamControlController extends Controller
{
    private $isWindows;

    private $workDir;
    private $script;
    private $logFile;
    private $debugFile;
    private $pidFile;
    private $highlightDir;
    private $ffmpegPath;
    private $bashPath;

    public function __construct()
    {
        $this->isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        // Load config safely
        $cfg = config('stream.' . ($this->isWindows ? 'windows' : 'linux'));

        if (!$cfg) {
            throw new \Exception("Config 'stream' tidak ditemukan atau rusak.");
        }

        $this->workDir      = rtrim($cfg['work_dir'] ?? '', '/');
        $this->script       = $this->workDir . '/' . ($cfg['script'] ?? '');
        $this->ffmpegPath   = $cfg['ffmpeg'] ?? '';
        $this->bashPath     = $cfg['bash'] ?? '';
        $this->highlightDir = $cfg['highlight'] ?? '';

        $this->logFile      = $this->isWindows
                                ? $this->workDir . '/ffmpeg_stream.log'
                                : '/tmp/ffmpeg_stream.log';

        $this->debugFile    = $this->isWindows
                                ? $this->workDir . '/laravel_exec_debug.log'
                                : '/tmp/laravel_exec_debug.log';

        $this->pidFile      = $this->isWindows
                                ? $this->workDir . '/ffmpeg_pid.txt'
                                : '/tmp/ffmpeg_pid.txt';

        // Validate essential files
        if (!is_dir($this->workDir)) {
            $this->logDebug("ERROR: work_dir tidak valid: {$this->workDir}");
        }
    }


    public function start()
    {
        $this->logDebug("=== START CALLED ===");

        // PREVENT: script missing
        if (!file_exists($this->script)) {
            $this->logDebug("ERROR: Script tidak ditemukan: {$this->script}");
            return response()->json(['error' => 'script_not_found'], 500);
        }

        if ($this->isWindows) {

            $output = shell_exec('tasklist | findstr /I "ffmpeg.exe"');
            if (!empty($output)) {
                return response()->json(['status' => 'already_running']);
            }

            // Run .bat file detached
            $cmd = "cd /d \"{$this->workDir}\" && start \"FFmpeg Stream\" /B \"{$this->script}\"";
            pclose(popen("cmd /C \"$cmd\"", "r"));

        } else {

            @chmod($this->script, 0755);

            $pid = trim(shell_exec("pgrep -x ffmpeg"));
            if ($pid !== '') {
                return response()->json(['status' => 'already_running']);
            }

            $cmd = "cd {$this->workDir} && nohup {$this->bashPath} {$this->script} > {$this->logFile} 2>&1 & echo $!";
            exec($cmd, $output);

            $pid = $output[0] ?? null;
            if ($pid) {
                file_put_contents($this->pidFile, $pid);
            }
        }

        $this->logDebug("Start executed OK");
        return response()->json(['status' => 'started']);
    }



    public function stop()
    {
        $this->logDebug("=== STOP CALLED ===");

        if ($this->isWindows) {

            shell_exec('taskkill /F /IM ffmpeg.exe >nul 2>&1');

        } else {

            if (file_exists($this->pidFile)) {
                $pid = trim(file_get_contents($this->pidFile));
                if ($pid) {
                    shell_exec("kill $pid");
                }
                unlink($this->pidFile);
            } else {
                shell_exec("pkill -f ffmpeg");
            }
        }

        return response()->json(['status' => 'stopped']);
    }



    public function status()
    {
        if ($this->isWindows) {
            $output = shell_exec('tasklist | findstr /I "ffmpeg.exe"');
            $isRunning = !empty($output);
        } else {
            $pid = trim(shell_exec("pgrep -x ffmpeg"));
            $isRunning = $pid !== '';
        }

        return response()->json([
            'status' => $isRunning ? 'running' : 'stopped'
        ]);
    }



    public function highlight()
    {
        $this->logDebug("=== HIGHLIGHT CALLED ===");

        if (!is_dir($this->highlightDir)) {
            mkdir($this->highlightDir, 0775, true);
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filePath = "{$this->highlightDir}/highlight_{$timestamp}.mp4";

        $rtsp = 'rtsp://127.0.0.1:8554/padel_live';

        if ($this->isWindows) {

            $cmd = "\"{$this->ffmpegPath}\" -rtsp_transport tcp -i \"{$rtsp}\" -t 15 -c copy \"{$filePath}\" > \"{$this->workDir}/ffmpeg_highlight.log\" 2>&1";
            pclose(popen("cmd /C \"$cmd\"", "r"));

        } else {

            $cmd = "{$this->ffmpegPath} -y -rtsp_transport tcp -i '{$rtsp}' -t 15 -c copy '{$filePath}' > /tmp/ffmpeg_highlight.log 2>&1 &";
            shell_exec($cmd);
        }

        $this->logDebug("Highlight CMD: $cmd");

        return response()->json([
            'status' => 'highlight_started',
            'file'   => $filePath,
        ]);
    }


    private function logDebug($text)
    {
        file_put_contents($this->debugFile, '[' . now() . "] $text\n", FILE_APPEND);
    }
}