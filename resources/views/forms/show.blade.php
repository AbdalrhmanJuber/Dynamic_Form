@extends('layouts.app')

@section('content')
    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="max-w-2xl mx-auto p-4">
        <h1 class="text-xl font-bold mb-4">{{ $form->name }}</h1>

        @if (session('success'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif

        <form id="dynForm" method="POST" action="{{ route('forms.submit', $form) }}" novalidate>
            @csrf

            @foreach ($schema['fields'] as $f)
                @php
                    $key = $f['key'];
                    $label = $f['label'] ?? ucfirst(str_replace('_', ' ', $key));
                    $type = $f['type'] ?? 'text';
                @endphp

                <div class="mb-4 field-wrap" data-field="{{ $key }}">
                    <label class="block font-medium mb-1">{{ $label }}</label>

                    @if ($type === 'select')
                        <select name="{{ $key }}" class="w-full border rounded p-2">
                            <option value="">Select…</option>
                            @foreach ($f['options'] ?? [] as $opt)
                                <option value="{{ $opt }}" @selected(old($key) == $opt)>
                                    {{ ucfirst($opt) }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="{{ $type }}" name="{{ $key }}" value="{{ old($key) }}"
                            class="w-full border rounded p-2" />
                    @endif

                    <div class="warning text-sm text-yellow-700 hidden"></div>
                    <div class="error text-sm text-red-600 hidden"></div>
                </div>
            @endforeach

            <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-500 focus:bg-blue-800">
                Submit
            </button>
        </form>
    </div>

    <script>
        (() => {
            const schema = @json($schema);
            let state = @json($state);
            const form = document.getElementById('dynForm');

            const q = sel => document.querySelector(sel);
            const qa = sel => [...document.querySelectorAll(sel)];

            const answers = () =>
                Object.fromEntries(schema.fields.map(f => [f.key, q(`[name="${f.key}"]`)?.value ?? '']));

            const render = () => {
                qa('.field-wrap').forEach(w => {
                    const k = w.dataset.field;
                    w.style.display = state.visible?.[k] === false ? 'none' : '';
                    const input = q(`[name="${k}"]`);
                    if (input) input.disabled = !!state.disabled?.[k];

                    const warn = w.querySelector('.warning');
                    const warns = state.warnings?.[k] || [];
                    warn.textContent = warns.join(' ');
                    warn.classList.toggle('hidden', !warns.length);
                });
            };

            async function evaluate() {
                const res = await fetch(@json(route('forms.evaluate', $form)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': q('input[name=_token]').value
                    },
                    body: JSON.stringify({
                        answers: answers()
                    })
                });

                if (!res.ok) return;
                const json = await res.json();
                state = json.state || state;
                render();
            }

            form.addEventListener('input', e => e.target.name && evaluate());
            form.addEventListener('change', e => e.target.name && evaluate());

            render();
            evaluate();
        })();
    </script>
@endsection
