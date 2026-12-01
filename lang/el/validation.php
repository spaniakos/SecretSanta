<?php

return [
    'required' => 'Το πεδίο :attribute είναι υποχρεωτικό.',
    'email' => 'Το πεδίο :attribute πρέπει να είναι έγκυρη διεύθυνση email.',
    'string' => 'Το πεδίο :attribute πρέπει να είναι κείμενο.',
    'boolean' => 'Το πεδίο :attribute πρέπει να είναι αληθές ή ψευδές.',
    'numeric' => 'Το πεδίο :attribute πρέπει να είναι αριθμός.',
    'date' => 'Το πεδίο :attribute πρέπει να είναι έγκυρη ημερομηνία.',
    'array' => 'Το πεδίο :attribute πρέπει να είναι λίστα.',
    'distinct' => 'Το πεδίο :attribute περιέχει διπλότυπη τιμή.',
    'min' => ['numeric' => 'Το πεδίο :attribute πρέπει να είναι τουλάχιστον :min.', 'array' => 'Το πεδίο :attribute πρέπει να έχει τουλάχιστον :min στοιχεία.', 'string' => 'Το πεδίο :attribute πρέπει να έχει τουλάχιστον :min χαρακτήρες.'],
    'max' => ['numeric' => 'Το πεδίο :attribute δεν πρέπει να υπερβαίνει το :max.', 'array' => 'Το πεδίο :attribute δεν πρέπει να έχει περισσότερα από :max στοιχεία.', 'string' => 'Το πεδίο :attribute δεν πρέπει να υπερβαίνει τους :max χαρακτήρες.'],
    'attributes' => ['name' => 'όνομα', 'email' => 'email', 'description' => 'περιγραφή', 'budget' => 'προϋπολογισμός', 'exchange_date' => 'ημερομηνία ανταλλαγής', 'participate' => 'συμμετοχή', 'organiser_name' => 'όνομα διοργανωτή', 'participants' => 'συμμετέχοντες', 'rows' => 'συμμετέχοντες', 'rows.*.name' => 'όνομα συμμετέχοντα', 'rows.*.email' => 'email συμμετέχοντα'],
];
