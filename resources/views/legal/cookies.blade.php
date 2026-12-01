@extends('layouts.santa')
@section('title',__('Cookie Policy'))
@section('content')
<article class="panel">
<h1>{{ __('Cookie Policy') }}</h1><h2>{{ __('Essential cookies only') }}</h2><p>{{ __('No advertising or analytics cookies') }}.</p>
@if(app()->getLocale() === 'el')
<p>Η εφαρμογή χρησιμοποιεί μόνο cookies πρώτου μέρους που είναι αναγκαία για την ασφαλή λειτουργία που ζητάτε. Δεν χρησιμοποιούμε Google Analytics, Google Ads, διαφημιστικά cookies, pixels παρακολούθησης ή προαιρετικά cookies. Η χρήση των αναγκαίων cookies δεν απαιτεί συγκατάθεση σύμφωνα με το άρθρο 4 παρ. 5 του ν. 3471/2006.</p>
<p><strong>{{ config('session.cookie') }}</strong>: αναγνωριστικό συνεδρίας για σύνδεση, επιλογή γλώσσας, αποθήκευση της ενημέρωσης cookies και ασφάλεια. <strong>XSRF-TOKEN</strong>: προστασία από πλαστογράφηση αιτημάτων. Διάρκεια σύμφωνα με τη ρύθμιση συνεδρίας (προεπιλογή 30 ημέρες αδράνειας, ανανεώνεται με τη χρήση). Μπορείτε να διαγράψετε ή να αποκλείσετε cookies από το πρόγραμμα περιήγησης, αλλά η σύνδεση και οι φόρμες ενδέχεται να μη λειτουργούν.</p>
<p>Δεν υπάρχουν προαιρετικές κατηγορίες προς ενεργοποίηση ή απόρριψη. Το κουμπί «Κατάλαβα» κλείνει την ενημέρωση για τη συνεδρία σας· δεν αποτελεί συγκατάθεση για παρακολούθηση. Μπορείτε πάντα να επιστρέψετε εδώ από το υποσέλιδο.</p>
@else
<p>This application uses only first-party cookies necessary for the secure functionality you request. There are no Google Analytics, Google Ads, advertising cookies, tracking pixels or optional cookies. Strictly necessary cookies are exempt from consent under Article 4(5) of Greek Law 3471/2006.</p>
<p><strong>{{ config('session.cookie') }}</strong>: session identifier for sign-in, language selection, cookie notice acknowledgement and security. <strong>XSRF-TOKEN</strong>: cross-site request forgery protection. Duration follows the session configuration (default 30 days of inactivity, renewed with use). You may delete or block cookies in your browser, but sign-in and forms may stop working.</p>
<p>There are no optional categories to enable or reject. The Understood button dismisses the notice for your session; it does not grant consent to tracking. This page is always available from the footer.</p>
@endif
<p><a href="{{ url('/privacy') }}">{{ __('Privacy Policy') }}</a></p>
<form method="post" action="{{ url('/cookies/acknowledge') }}">@csrf<button>{{ __('Understood') }}</button></form>
</article>
@endsection
