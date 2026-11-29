<?php

namespace App\Http\Controllers;

use App\Services\LeadIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class EnquiryController extends Controller
{
    public function __invoke(Request $request, LeadIntake $intake): JsonResponse
    {
        if ($request->filled('website')) {
            return response()->json(['received' => true], 201);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^\+?(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*$)[0-9 ()-]+$/D'],
            'subject' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['General enquiry', 'Property purchase', 'Project information', 'Construction / design services'])],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'propertyId' => ['nullable', 'alpha_dash:ascii', 'max:255'],
            'projectId' => ['nullable', 'alpha_dash:ascii', 'max:255'],
        ]);

        $enquiry = $intake->website($data);
        if ($recipient = config('mail.enquiry_to')) {
            try {
                Mail::raw("Website enquiry #{$enquiry->id} has been saved in the ADB admin panel.", function ($mail) use ($recipient): void {
                    $mail->to($recipient)->subject('New website enquiry');
                });
            } catch (Throwable $error) {
                report($error);
            }
        }

        return response()->json(['received' => true], 201);
    }
}
