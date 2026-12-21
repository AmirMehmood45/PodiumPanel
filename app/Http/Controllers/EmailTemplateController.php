<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use Illuminate\Http\Request;

class EmailTemplateController extends Controller
{
    public function index()
    {
        $templates = EmailTemplate::orderBy('name')->get();
        return view('admin.email_templates.index', compact('templates'));
    }

    public function edit(EmailTemplate $email_template)
    {
        return view('admin.email_templates.edit', compact('email_template'));
    }

    public function update(Request $request, EmailTemplate $email_template)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $email_template->update($validated);

        return redirect()->route('admin.email_templates.index')
            ->with('success', 'Email template updated successfully.');
    }
}
