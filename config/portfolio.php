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

    // PDF of the online CV, served from public/; the download buttons show only when it exists.
    // Not under public/cv/: a real "cv" folder would hide the /cv page.
    // After changing the CV, rebuild it from the running site (Chrome headless), e.g.:
    //   chrome --headless=new --no-pdf-header-footer --print-to-pdf=public/downloads/MD-Tanvir-Hossain-CV.pdf http://127.0.0.1:8000/cv
    // public/robots.txt keeps /downloads/ out of search engines.
    'cv_path' => 'downloads/MD-Tanvir-Hossain-CV.pdf',

];
