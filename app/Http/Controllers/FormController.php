<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Validator;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\FormDataSanitizer;
use App\Services\FormRuleEngine;
use App\Services\FormValidationBuilder;
use Illuminate\Http\Request;

class FormController extends Controller
{
    public function show(Form $form, FormRuleEngine $engine)
    {
        $schema = $form->schema;
        $state = $engine->evaluate($schema, []);
        return view('forms.show', compact('form', 'schema', 'state'));
    }

    public function evaluate(Request $request, Form $form, FormRuleEngine $engine, FormDataSanitizer $san)
    {
        $schema = $form->schema;
        $answers = $request->input('answers', []);
        if (!is_array($answers)) {
            $answers = [];
        }

        $answers = $san->castBySchema($schema, $answers);

        $state = $engine->evaluate($schema, $answers);

        // Apply mutations (e.g., set discount null if disabled)
        $answers = $san->applyMutations($answers, $state);

        return response()->json([
            'state' => $state,
            'answers' => $answers,
        ]);
    }

    public function submit(
        Request $request,
        Form $form,
        FormRuleEngine $engine,
        FormValidationBuilder $vb,
        FormDataSanitizer $san
    ) {
        $schema = $form->schema;
        $answers = $request->except(['_token']);
        $answers = $san->castBySchema($schema, $answers);

        // Re-evaluate rules server-side (never trust frontend)
        $state = $engine->evaluate($schema, $answers);

        // Apply server-side mutations first
        $answers = $san->applyMutations($answers, $state);

        // Build rules ONLY for visible fields
        $rules = $vb->buildRules($schema, $state);
        $messages = $vb->messages($schema);

        $validator = Validator::make($answers, $rules, $messages);

        if ($validator->fails()) {
            // Structured errors for JS UI
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->toArray(),
                    'state' => $state,
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        // Recommended: strip hidden fields before saving
        $clean = $san->stripHidden($answers, $state);

        FormSubmission::create([
            'form_id' => $form->id,
            'data' => $clean,
        ]);

        return back()->with('success', 'Submitted successfully.');
    }
}
