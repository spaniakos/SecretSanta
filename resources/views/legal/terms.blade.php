@extends('layouts.santa')
@section('title',__('Terms and Conditions'))
@section('content')
<article class="panel">
<h1>{{ __('Terms and Conditions') }}</h1><p class="muted">{{ __('Last updated') }}: 2026-12-01</p>
<p>{{ __('Service operator') }}: {{ config('legal.operator') }} · {{ __('Contact') }}: {{ config('legal.contact') }}</p>
@if(app()->getLocale() === 'el')
<h2>1. Δωρεάν χριστουγεννιάτικη υπηρεσία</h2>
<p>Το Secret Santa είναι μια δωρεάν υπηρεσία ανοικτού κώδικα για την οργάνωση ανταλλαγών δώρων, διαθέσιμη χωρίς συνδρομή, διαφημίσεις ή υποχρέωση αγοράς. Η χρήση της είναι προαιρετική. Οι συμμετέχοντες συμφωνούν μεταξύ τους για τα δώρα, τον προϋπολογισμό και τις ημερομηνίες.</p>
<h2>2. Υποχρεώσεις χρηστών</h2><p>Χρησιμοποιείτε νόμιμα την υπηρεσία, δηλώνετε στοιχεία που δικαιούστε να χρησιμοποιήσετε και προστατεύετε τους προσωπικούς συνδέσμους σύνδεσης. Οι διοργανωτές προσκαλούν μόνο άτομα που εύλογα αναμένουν την πρόσκληση, τα ενημερώνουν και δεν χρησιμοποιούν την υπηρεσία για ανεπιθύμητα μηνύματα, παρενόχληση ή παράνομη επεξεργασία δεδομένων. Οι ανήλικοι χρησιμοποιούν την υπηρεσία μόνο με την κατάλληλη γονική ή κηδεμονική άδεια όπου απαιτείται.</p>
<h2>3. Κλήρωση και ευθύνη συμμετεχόντων</h2><p>Η οριστικοποίηση της ομάδας κλειδώνει την κλήρωση. Η υπηρεσία δεν συμμετέχει στην αγορά, πληρωμή, αποστολή ή παράδοση δώρων και δεν εγγυάται ότι κάποιος θα συμμετάσχει ή θα τηρήσει τις συμφωνίες του. Μην κοινοποιείτε τον παραλήπτη σας ή προσωπικούς συνδέσμους χωρίς άδεια.</p>
<h2>4. Χωρίς εγγύηση και περιορισμός ευθύνης</h2><p>Η υπηρεσία παρέχεται ως έχει και όπως είναι διαθέσιμη, χωρίς εγγύηση αδιάλειπτης λειτουργίας, ακρίβειας, ασφάλειας, παράδοσης email ή καταλληλότητας για συγκεκριμένο σκοπό, στον βαθμό που επιτρέπει ο νόμος. Στον μέγιστο νόμιμο βαθμό ο υπεύθυνος δεν ευθύνεται για απώλεια δώρων, διαφωνίες, έμμεσες ζημίες, διακοπές ή απώλεια δεδομένων. Δεν αποκλείεται ευθύνη που δεν επιτρέπεται να αποκλειστεί, συμπεριλαμβανομένου δόλου, βαριάς αμέλειας ή υποχρεωτικών δικαιωμάτων καταναλωτών και προστασίας δεδομένων.</p>
<h2>5. Άδεια και διαθεσιμότητα</h2><p>Ο κώδικας διατίθεται υπό GNU AGPL-3.0-only. Η άδεια αφορά το λογισμικό, όχι τα προσωπικά δεδομένα των χρηστών. Η υπηρεσία μπορεί να ενημερώνεται, να περιορίζεται για λόγους ασφάλειας ή να διακόπτεται. Ουσιώδεις αλλαγές γνωστοποιούνται κατάλληλα. Εφαρμόζεται το ελληνικό δίκαιο, με την επιφύλαξη υποχρεωτικών κανόνων και δικαιωμάτων προσφυγής του χρήστη.</p>
@else
<h2>1. A free Christmas service</h2><p>Secret Santa is a free, open-source gift-exchange organiser for everyone, without subscriptions, advertising or any obligation to purchase gifts. Participation is voluntary. Participants arrange gifts, budgets and dates among themselves.</p>
<h2>2. User responsibilities</h2><p>Use the service lawfully, provide details you are entitled to use and protect personal sign-in links. Organisers must invite only people who reasonably expect the invitation, inform them, and not use the service for spam, harassment or unlawful data processing. Minors may use the service only with appropriate parental or guardian permission where required.</p>
<h2>3. Draws and gifts</h2><p>Finalising a group locks its draw. The service does not buy, sell, pay for, ship or deliver gifts and does not guarantee that participants will fulfil their commitments. Do not disclose your recipient or personal sign-in links without authorisation.</p>
<h2>4. No warranty and limitation of liability</h2><p>The service is provided as is and as available, without warranties of uninterrupted operation, accuracy, security, email delivery or fitness for a particular purpose, to the extent permitted by law. To the maximum lawful extent the operator is not liable for missing gifts, disputes, indirect losses, interruptions or data loss. Nothing excludes liability that cannot lawfully be excluded, including intentional misconduct, gross negligence or mandatory consumer and data protection rights.</p>
<h2>5. Licence and availability</h2><p>The software is licensed under GNU AGPL-3.0-only. The licence applies to software, not users' personal data. The service may be updated, restricted for security or discontinued. Material changes will be appropriately communicated. Greek law applies subject to mandatory rules and users' applicable rights to seek remedies.</p>
@endif
<p><a href="https://github.com/spaniakos/SecretSanta/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">GNU AGPL-3.0</a> · <a href="{{ url('/privacy') }}">{{ __('Privacy Policy') }}</a></p>
</article>
@endsection
