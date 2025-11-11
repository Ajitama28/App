<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StreamControlController extends Controller
{
    /**
     * Configuration paths for the MediaMTX + FFmpeg process.
     */
    private $workDir   = '/home/code/Documents/mediamtx_v1.15.3_linux_amd64';
    private $script    = '/home/code/Documents/mediamtx_v1.15.3_linux_amd64/transcode.sh';
    private $logFile   = '/tmp/ffmpeg_stream.log';
    private $debugFile = '/tmp/laravel_exec_debug.log';
    private $pidFile   = '/tmp/ffmpeg_pid.txt';

    /**
     * Start the FFmpeg stream process via shell command.
     */
    public function start()
    {
        $workDir   = $this->workDir;
        $script    = $this->script;
        $logFile   = $this->logFile;
        $debugFile = $this->debugFile;

        // Log: start called
        file_put_contents($debugFile, "Start called at " . now() . "\n", FILE_APPEND);

        // --- Check if ffmpeg is already running ---
        $pid = trim(shell_exec("pgrep -x ffmpeg"));
        $isRunning = ($pid !== '' && file_exists("/proc/$pid"));

        file_put_contents(
            $debugFile,
            "Checked PID: $pid | Exists in /proc? " . ($isRunning ? 'yes' : 'no') . "\n",
            FILE_APPEND
        );

        // --- Already running ---
        if ($isRunning) {
            file_put_contents($debugFile, "Already running, PID=$pid\n", FILE_APPEND);
            return response()->json(['status' => 'already_running']);
        }

        // --- Ensure script executable ---
        @chmod($script, 0755);

        // --- Command: run transcode.sh with nohup ---
        $cmd = "cd {$workDir} && nohup /usr/bin/bash {$script} > {$logFile} 2>&1 & echo $!";

        exec($cmd, $output, $returnCode);

        file_put_contents(
            $debugFile,
            "Executed: $cmd\nOutput: " . implode("\n", $output) . "\nReturn code: $returnCode\n\n",
            FILE_APPEND
        );

        // --- Return response ---
        return response()->json([
            'status' => $returnCode === 0 ? 'started' : 'error',
            'pid'    => $output[0] ?? null,
        ]);
    }

    /**
     * Stop the running FFmpeg process.
     */
    public function stop()
    {
        // --- If PID file exists, stop that specific process ---
        if (file_exists($this->pidFile)) {
            $pid = trim(file_get_contents($this->pidFile));
            shell_exec("kill $pid");
            unlink($this->pidFile);

            return response()->json([
                'status' => 'stopped',
                'pid'    => $pid,
            ]);
        }

        // --- Fallback: kill any ffmpeg with matching arguments ---
        shell_exec("pkill -f 'ffmpeg -loglevel info -rtsp_transport tcp'");

        return response()->json(['status' => 'stopped']);
    }

    /**
     * Check whether FFmpeg is currently running.
     */
    public function status()
    {
        $isRunning = trim(shell_exec("pgrep -f 'ffmpeg -loglevel info -rtsp_transport tcp'"));

        return response()->json([
            'status' => $isRunning !== '' ? 'running' : 'stopped',
        ]);
    }

    public function highlight()
{
    $highlightDir = '/home/code/Documents/mediamtx_v1.15.3_linux_amd64/highlight';
    $timestamp = now()->format('Y-m-d_H-i-s');
    $filePath = "{$highlightDir}/highlight_{$timestamp}.mp4";

    // ensure highlight dir exists
    if (!file_exists($highlightDir)) {
        mkdir($highlightDir, 0775, true);
    }

    // connect to MediaMTX (not the camera directly)
    $localRtsp = 'rtsp://127.0.0.1:8554/padel_live';

    // record 15 seconds from current stream
    $cmd = "/usr/bin/ffmpeg -y -rtsp_transport tcp -i '{$localRtsp}' -t 15 -c copy '{$filePath}' > /tmp/ffmpeg_highlight.log 2>&1 &";

    shell_exec($cmd);

    // optional: log the command for debugging
    file_put_contents('/tmp/laravel_exec_debug.log', "Highlight CMD: $cmd\n", FILE_APPEND);

    return response()->json([
        'status' => 'highlight_started',
        'file'   => $filePath,
    ]);
}


}
