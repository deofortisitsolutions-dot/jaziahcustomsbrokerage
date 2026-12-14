<?php

namespace App\Http\Controllers;

use App\Models\ContactInquiry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactInquiryController extends Controller
{
    public function index(Request $request)
    {
        $query = ContactInquiry::with('handler')->latest();
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->q) {
            $search = trim((string) $request->q);
            $query->where(fn ($item) => $item->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%"));
        }

        return view('inquiries.index', ['inquiries' => $query->paginate(30)->withQueryString()]);
    }

    public function update(Request $request, ContactInquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['NEW', 'IN PROGRESS', 'RESOLVED'])],
        ]);
        $resolved = $data['status'] === 'RESOLVED';
        $inquiry->update($data + [
            'handled_at' => $resolved ? now() : null,
            'handled_by' => $resolved ? $request->user()->id : null,
        ]);

        return back()->with('success', 'Inquiry status updated.');
    }
}
