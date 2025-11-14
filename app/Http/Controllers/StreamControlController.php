<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class StreamControlController extends Controller
{
    private $os;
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
        $this->os = strtoupper(substr(PHP_OS, 0, 3));
        $this->isWindows = $this->os === 'WIN';

        if ($this->isWindows) {
            $cfg = config('stream.windows');
        } else {
            $cfg = config('stream.linux');
        }

        $this->workDir      = $cfg['work_dir'];
        $this->script = $this->workDir . '/' . $cfg['script'];
        $this->ffmpegPath   = $cfg['ffmpeg'];
        $this->bashPath     = $cfg['bash'];
        $this->highlightDir = $cfg['highlight'];

        $this->logFile   = $this->isWindows
            ? $this->workDir . '/ffmpeg_stream.log'
            : '/tmp/ffmpeg_stream.log';

        $this->debugFile = $this->isWindows
            ? $this->workDir . '/laravel_exec_debug.log'
            : '/tmp/laravel_exec_debug.log';

        $this->pidFile = $this->isWindows
            ? $this->workDir . '/ffmpeg_pid.txt'
            : '/tmp/ffmpeg_pid.txt';
    }



    /**
     * Start FFmpeg stream process.
     */
    public function start()
    {
        $this->logDebug("=== START CALLED ===");

        if ($this->isWindows) {
            // Check if ffmpeg.exe already running
            $checkCmd = 'tasklist | findstr /I "ffmpeg.exe"';
            $output = shell_exec($checkCmd);

            if (!empty($output)) {
                $this->logDebug("FFmpeg already running on Windows.");
                return response()->json(['status' => 'already_running']);
            }

            // Run the .bat file detached
            $cmd = "cd /d \"{$this->workDir}\" && start \"FFmpeg Stream\" /B \"{$this->script}\"";
            pclose(popen("start /B cmd /C \"$cmd\"", "r"));
        } else {
            // Linux version
            $pid = trim(shell_exec("pgrep -x ffmpeg"));
            if ($pid !== '') {
                $this->logDebug("FFmpeg already running on Linux, PID=$pid");
                return response()->json(['status' => 'already_running']);
            }

            @chmod($this->script, 0755);
            $cmd = "cd {$this->workDir} && nohup {$this->bashPath} {$this->script} > {$this->logFile} 2>&1 & echo $!";
            exec($cmd, $output, $returnCode);
            $pid = $output[0] ?? null;
            file_put_contents($this->pidFile, $pid);
        }

        $this->logDebug("Start command executed successfully.");

        return response()->json(['status' => 'started']);
    }

    /**
     * Stop the running FFmpeg process.
     */
    public function stop()
    {
        $this->logDebug("=== STOP CALLED ===");

        if ($this->isWindows) {
            // Kill ffmpeg.exe on Windows
            shell_exec('taskkill /F /IM ffmpeg.exe >nul 2>&1');
        } else {
            // Kill ffmpeg on Linux
            if (file_exists($this->pidFile)) {
                $pid = trim(file_get_contents($this->pidFile));
                shell_exec("kill $pid");
                unlink($this->pidFile);
            } else {
                shell_exec("pkill -f 'ffmpeg -loglevel info -rtsp_transport tcp'");
            }
        }

        return response()->json(['status' => 'stopped']);
    }

    /**
     * Check if FFmpeg is running.
     */
    public function status()
    {
        if ($this->isWindows) {
            $output = shell_exec('tasklist | findstr /I "ffmpeg.exe"');
            $isRunning = !empty($output);
        } else {
            $pid = trim(shell_exec("pgrep -f 'ffmpeg -loglevel info -rtsp_transport tcp'"));
            $isRunning = $pid !== '';
        }

        return response()->json(['status' => $isRunning ? 'running' : 'stopped']);
    }

    /**
     * Record a 15-second highlight clip.
     */
    public function highlight()
    {
        $this->logDebug("=== HIGHLIGHT CALLED ===");

        if (!file_exists($this->highlightDir)) {
            mkdir($this->highlightDir, 0775, true);
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filePath = "{$this->highlightDir}/highlight_{$timestamp}.mp4";

        $localRtsp = 'rtsp://127.0.0.1:8554/padel_live';

        if ($this->isWindows) {
            $cmd = "\"{$this->ffmpegPath}\" -rtsp_transport tcp -i \"{$localRtsp}\" -t 15 -c copy \"{$filePath}\" > \"{$this->workDir}/ffmpeg_highlight.log\" 2>&1";
            pclose(popen("start /B cmd /C \"$cmd\"", "r"));
        } else {
            $cmd = "{$this->ffmpegPath} -y -rtsp_transport tcp -i '{$localRtsp}' -t 15 -c copy '{$filePath}' > /tmp/ffmpeg_highlight.log 2>&1 &";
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
