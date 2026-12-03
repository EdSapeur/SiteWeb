<?php

namespace App\Http\Controllers;

use App\Mail\ManuscriptSubmissionMail;
use App\Models\Manuscript;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ManuscriptController extends Controller
{
    public function show()
    {
        return view('pages.manuscrit');
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:en_projet,en_ecriture,en_relecture,finalise'],
            'message' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $manuscript = new Manuscript([
            'user_id' => $user->id,
            'ref' => $this->uniqueRef(),
            'title' => $data['title'],
            'status' => $data['status'],
            'message' => $data['message'] ?? null,
        ]);

        if ($request->hasFile('file')) {
            $manuscript->file_path = $request->file('file')->store('manuscrits', 'public');
        }

        $manuscript->save();

        Mail::to('manuscrit@leseditionsdusapeur.fr')
            ->cc($user->email)
            ->send(new ManuscriptSubmissionMail($manuscript, $user));

        return redirect()->route('manuscrit.show')
            ->with('status', "Votre manuscrit a bien été envoyé, merci — référence {$manuscript->ref}.");
    }

    protected function uniqueRef(): string
    {
        $ref = Manuscript::generateRef();
        while (Manuscript::where('ref', $ref)->exists()) {
            $ref .= '-'.random_int(10, 99);
        }

        return $ref;
    }
}
