<?php

/*
|--------------------------------------------------------------------------
| Portfolio profile
|--------------------------------------------------------------------------
|
| Contact basics used across the site. Experience, skills and projects are
| managed in the admin panel (seeded by Database\Seeders\PortfolioSeeder).
|
*/

return [

    'name' => 'MD Tanvir Hossain',
    'email' => 'contact@mdtanvir.com',
    'linkedin' => 'https://www.linkedin.com/in/tanvir-cs',
    'github' => 'https://github.com/tanvir-cs',

    // Shown on the online CV (/cv). Leave a value empty to hide it.
    'headline' => 'Senior Software Engineer',
    'phone' => '+8801401440847',
    'location' => 'Dhaka, Bangladesh',
    'website' => 'https://mdtanvir.com',
    'education' => [
        [
            'school' => 'American International University-Bangladesh',
            'degree' => [
                'en' => 'B.Sc. in Software Engineering',
                'de' => 'B.Sc. in Software Engineering',
            ],
            'period' => '2014 - 2019',
        ],
    ],

    // Place your CV at public/cv/MD-Tanvir-Hossain-CV.pdf to enable the download button.
    'cv_path' => 'cv/MD-Tanvir-Hossain-CV.pdf',

];
