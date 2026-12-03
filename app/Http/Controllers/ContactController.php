<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => [$user ? 'nullable' : 'required', 'string', 'max:255'],
            'email' => [$user ? 'nullable' : 'required', 'email'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // Signed-in users can't edit these fields client-side (readonly), but
        // enforce it server-side too rather than trust whatever was posted.
        if ($user) {
            $data['name'] = $user->name;
            $data['email'] = $user->email;
        }

        ContactMessage::create($data);

        $mail = Mail::to('contact@leseditionsdusapeur.fr');
        if ($request->boolean('send_copy')) {
            $mail->cc($data['email']);
        }
        $mail->send(new ContactMessageMail($data['name'], $data['email'], $data['message']));

        return redirect()->route('contact')
            ->with('status', 'Votre message a bien été envoyé, merci — nous vous répondrons rapidement.');
    }
}
