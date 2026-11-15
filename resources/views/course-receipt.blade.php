@extends('printable')

@php
    $timezone = config('trials.timezone');
    $date = fn ($value) => $value->setTimezone($timezone)->locale('fr')->isoFormat('LL');
    $money = fn (int $cents) => number_format($cents / 100, 2, ',', ' ').' '.($enrollment->currency === 'EUR' ? '€' : $enrollment->currency);
@endphp

@section('title', 'Reçu '.$receipt['number'])

@section('content')
    <h1>Reçu de paiement</h1>
    <p class="subtitle">N° {{ $receipt['number'] }} · payé le {{ $date($receipt['paid_at']) }}</p>

    <div class="parties">
        <div>
            <h2>Émis par</h2>
            <p>{{ config('legal.company_name') }}</p>
            <p class="muted">{{ config('legal.legal_form') }}</p>
            <p class="muted">{{ config('legal.registration') }}</p>
            <p class="muted">{{ config('legal.address') }}</p>
            <p class="muted">{{ config('legal.email') }}</p>
        </div>
        <div>
            <h2>Pour</h2>
            <p>{{ $enrollment->user->name }}</p>
            <p class="muted">{{ $enrollment->user->email }}</p>
        </div>
    </div>

    <table>
        <tr>
            <th>Désignation</th>
            <th class="amount">Montant</th>
        </tr>
        <tr>
            <td>
                Parcours d’allemand {{ $cohort->level->label() }} · {{ $cohort->format->label() }}, rythme {{ $cohort->rhythm->label() }}<br>
                <span class="muted">Du {{ $date($cohort->starts_at) }} au {{ $date($cohort->ends_at) }} · {{ config('courses.total_hours') }} heures de cours</span>
                @if ($receipt['installment_label'])
                    <br><span class="muted">{{ $receipt['installment_label'] }} · total du parcours {{ $money($enrollment->amount_cents) }}</span>
                @endif
            </td>
            <td class="amount">{{ $money($receipt['amount_cents']) }}</td>
        </tr>
        <tr class="total">
            <td>Total payé</td>
            <td class="amount">{{ $money($receipt['amount_cents']) }}</td>
        </tr>
    </table>

    <table>
        <tr><th>Mode de paiement</th><td>{{ $enrollment->payment_method->label() }}</td></tr>
        @if ($receipt['refunded_cents'] > 0)
            <tr><th>Remboursé</th><td>{{ $money($receipt['refunded_cents']) }}</td></tr>
        @endif
        <tr><th>TVA</th><td>{{ config('legal.vat_mention') }}</td></tr>
    </table>

    <div class="footer">
        <span>Référence de l’inscription : {{ $enrollment->id }}</span>
        <span>Émis le {{ now($timezone)->locale('fr')->isoFormat('LL') }}</span>
    </div>
@endsection
