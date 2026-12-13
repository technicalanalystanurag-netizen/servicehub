<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default hashing driver that will be used to
    | hash your passwords. Bcrypt and Argon2 are supported out of the box.
    |
    */

    'driver' => 'bcrypt',

    /*
    |--------------------------------------------------------------------------
    | Bcrypt Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | values are hashed using the Bcrypt algorithm. The "cost" option controls
    | the computational "cost" that is applied when hashing a given value.
    |
    */

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Argon Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | values are hashed using the Argon algorithm. These options allow you to
    // control the "time cost", "memory cost", and "threads" of the hashing.
    |
    */

    'argon' => [
        'memory' => 1024,
        'time' => 2,
        'threads' => 1,
    ],

];
