<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\QaArchive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Everything the site holds as questions and answers, out of the site: a file
 * to download now, and the copies the daily run leaves on the server.
 */
class ExportController extends Controller
{
    public function __construct(private readonly QaArchive $archive) {}

    public function index(): View
    {
        return view('admin.export', [
            'counts' => $this->archive->counts(),
            'files' => $this->archive->files(),
        ]);
    }

    public function questionsJson(): Response
    {
        $body = json_encode($this->archive->payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return $this->download('tarkeeba-qa-'.now()->format('Y-m-d').'.json', 'application/json; charset=UTF-8', (string) $body);
    }

    public function questionsCsv(): Response
    {
        return $this->download('tarkeeba-questions-'.now()->format('Y-m-d').'.csv', 'text/csv; charset=UTF-8', $this->archive->csvQuestions());
    }

    public function answersCsv(): Response
    {
        return $this->download('tarkeeba-answers-'.now()->format('Y-m-d').'.csv', 'text/csv; charset=UTF-8', $this->archive->csvAnswers());
    }

    /** Writes a copy on the server now, the same one the daily run writes. */
    public function store(): RedirectResponse
    {
        $backup = $this->archive->backupDatabase();
        $export = $this->archive->writeExport();

        foreach ([QaArchive::BACKUP_DIR, QaArchive::EXPORT_DIR] as $directory) {
            $this->archive->prune($directory, 14);
        }

        return redirect()
            ->route('admin.export.index')
            ->with('status', __('site.admin.export_done', [
                'db' => basename($backup['path']),
                'json' => basename($export['path']),
            ]));
    }

    /** One of the copies the daily run left on the server. */
    public function downloadFile(string $file): BinaryFileResponse
    {
        $path = $this->archive->path($file);

        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Disposition' => 'attachment; filename="'.basename($path).'"',
        ]);
    }

    private function download(string $name, string $type, string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
