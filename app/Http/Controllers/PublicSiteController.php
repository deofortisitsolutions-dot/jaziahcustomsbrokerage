<?php

namespace App\Http\Controllers;

use App\Models\ContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('site.home');
    }

    public function about(): View
    {
        return view('site.about');
    }

    public function services(): View
    {
        return view('site.services');
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function sendContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'max:0'],
        ]);

        unset($data['website']);
        ContactInquiry::create([
            ...$data,
            'status' => 'NEW',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $recipient = config('company.email');
        $body = implode("\n", [
            'Website inquiry from '.$data['name'],
            'Email: '.$data['email'],
            'Phone: '.(($data['phone'] ?? null) ?: 'Not provided'),
            'Subject: '.$data['subject'],
            '',
            $data['message'],
        ]);

        if ($recipient && config('mail.default') !== 'log') {
            try {
                Mail::raw($body, function ($mail) use ($data, $recipient) {
                    $mail->to($recipient)
                        ->replyTo($data['email'], $data['name'])
                        ->subject('Website inquiry: '.$data['subject']);
                });
            } catch (\Throwable $exception) {
                report($exception);
            }
        } else {
            Log::notice('Website inquiry stored in the admin inbox; email delivery is not configured.');
        }

        return back()->with('success', 'Thank you. Your inquiry has been received by our team.');
    }
}
