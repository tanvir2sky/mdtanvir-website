<?php

namespace Database\Seeders;

use App\Models\Experience;
use App\Models\Project;
use App\Models\SkillGroup;
use Illuminate\Database\Seeder;

/**
 * Home page content (experience, skills, projects) in English and German.
 * Records are only created when missing, so edits made in the admin are kept.
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::experiences() as $order => $experience) {
            Experience::query()->firstOrCreate(
                ['company' => $experience['company']],
                $experience + ['sort_order' => $order + 1]
            );
        }

        foreach ($this->skillGroups() as $order => $group) {
            if (! SkillGroup::query()->where('name->en', $group['name']['en'])->exists()) {
                SkillGroup::query()->create($group + ['sort_order' => $order + 1]);
            }
        }

        foreach ($this->projects() as $order => $project) {
            Project::query()->firstOrCreate(
                ['slug' => $project['slug']],
                $project + ['sort_order' => $order + 1]
            );
        }
    }

    /** Work history, kept in line with LinkedIn. Also used by the 2026_12_12 data migration. */
    public static function experiences(): array
    {
        return [
            [
                'company' => 'Altruan GmbH',
                'url' => 'https://altruan.de',
                'period' => 'Nov 2023 - Present',
                'is_current' => true,
                'role' => ['en' => 'Full-stack Developer', 'de' => 'Full-Stack-Entwickler'],
                'focus' => [
                    'en' => [
                        ['icon' => 'fas fa-brain', 'title' => 'AI features', 'text' => 'LLM-powered features shipped in production Laravel apps.'],
                        ['icon' => 'fab fa-laravel', 'title' => 'Laravel platforms', 'text' => 'Scalable web applications and RESTful APIs.'],
                        ['icon' => 'fab fa-shopify', 'title' => 'Shopify solutions', 'text' => 'Custom Shopify builds and integrations.'],
                    ],
                    'de' => [
                        ['icon' => 'fas fa-brain', 'title' => 'KI-Features', 'text' => 'LLM-gestützte Features in produktiven Laravel-Anwendungen.'],
                        ['icon' => 'fab fa-laravel', 'title' => 'Laravel-Plattformen', 'text' => 'Skalierbare Webanwendungen und RESTful APIs.'],
                        ['icon' => 'fab fa-shopify', 'title' => 'Shopify-Lösungen', 'text' => 'Individuelle Shopify-Lösungen und Integrationen.'],
                    ],
                ],
                'highlights' => [
                    'en' => [
                        'Building Laravel applications that simplify Shopify integration and make e-commerce management seamless.',
                        'Developing Shopify Checkout UI Extensions, Admin Extensions, Liquid theme integrations and custom Shopify apps that automate workflows.',
                        'Building LLM-powered product features: API integration, prompt design, queued background processing, and keeping cost and latency under control.',
                        'Speeding up delivery with AI coding assistants (Claude Code, Copilot) and agentic development workflows.',
                        'Working remotely in a cross-functional team based in Germany.',
                    ],
                    'de' => [
                        'Entwicklung von Laravel-Anwendungen, die die Shopify-Integration vereinfachen und das E-Commerce-Management erleichtern.',
                        'Entwicklung von Shopify Checkout UI Extensions, Admin Extensions, Liquid-Theme-Integrationen und individuellen Shopify-Apps zur Automatisierung von Abläufen.',
                        'Entwicklung LLM-gestützter Produktfeatures: API-Integration, Prompt-Design, Hintergrundverarbeitung über Queues sowie Kontrolle von Kosten und Latenz.',
                        'Schnellere Umsetzung mit KI-Coding-Assistenten (Claude Code, Copilot) und agentischen Entwicklungs-Workflows.',
                        'Remote-Arbeit in einem funktionsübergreifenden Team in Deutschland.',
                    ],
                ],
                'tags' => ['Laravel', 'PHP', 'Shopify', 'Checkout UI Extensions', 'Liquid', 'LLM APIs', 'Claude Code'],
            ],
            [
                'company' => 'technoPLUS IT',
                'url' => 'https://technoplusit.com.au',
                'period' => 'Mar 2018 - Nov 2023',
                'is_current' => false,
                'role' => ['en' => 'Senior Software Engineer', 'de' => 'Senior Softwareentwickler'],
                'highlights' => [
                    'en' => [
                        'Developed scalable, high-performance web applications with Laravel, MySQL and modern web technologies.',
                        'Built university management and learning management systems (LMS) for academic operations and online education.',
                        'Built quality monitoring systems that streamline processes and compliance.',
                        'Delivered tailored Laravel applications for clients, from concept to deployment.',
                    ],
                    'de' => [
                        'Entwicklung skalierbarer, leistungsstarker Webanwendungen mit Laravel, MySQL und modernen Webtechnologien.',
                        'Entwicklung von Hochschulverwaltungs- und Lernmanagementsystemen (LMS) für akademische Abläufe und Online-Lehre.',
                        'Entwicklung von Qualitätsüberwachungssystemen für effiziente Prozesse und Compliance.',
                        'Umsetzung individueller Laravel-Anwendungen für Kunden, vom Konzept bis zum Deployment.',
                    ],
                ],
                'tags' => ['Laravel', 'PHP', 'MySQL', 'Vue.js', 'Livewire', 'Tailwind CSS', 'Redis', 'Docker'],
            ],
            [
                'company' => 'Creativeitem',
                'url' => 'https://www.creativeitem.com',
                'period' => 'Oct 2017 - Mar 2018',
                'is_current' => false,
                'role' => ['en' => 'Junior Software Engineer', 'de' => 'Junior Softwareentwickler'],
                'highlights' => [
                    'en' => [
                        'Developed CodeIgniter-based web applications.',
                        'Contributed to the Ekattor School Management System, a product for educational institutions.',
                        'Worked on Android app development to bring products to mobile.',
                    ],
                    'de' => [
                        'Entwicklung von Webanwendungen auf Basis von CodeIgniter.',
                        'Mitarbeit am Ekattor School Management System, einem Produkt für Bildungseinrichtungen.',
                        'Mitarbeit an der Android-App-Entwicklung, um Produkte mobil verfügbar zu machen.',
                    ],
                ],
                'tags' => ['CodeIgniter', 'PHP', 'MySQL', 'Java', 'Android', 'REST APIs'],
            ],
        ];
    }

    private function skillGroups(): array
    {
        return [
            [
                'icon' => 'fas fa-server',
                'name' => ['en' => 'Backend', 'de' => 'Backend'],
                'items' => [
                    'en' => ['Laravel', 'PHP', 'RESTful APIs', 'MySQL', 'PostgreSQL'],
                    'de' => ['Laravel', 'PHP', 'RESTful APIs', 'MySQL', 'PostgreSQL'],
                ],
            ],
            [
                'icon' => 'fas fa-code',
                'name' => ['en' => 'Frontend', 'de' => 'Frontend'],
                'items' => [
                    'en' => ['HTML5', 'CSS3', 'JavaScript', 'TailwindCSS', 'Responsive Design'],
                    'de' => ['HTML5', 'CSS3', 'JavaScript', 'TailwindCSS', 'Responsive Design'],
                ],
            ],
            [
                'icon' => 'fas fa-shopping-cart',
                'name' => ['en' => 'E-commerce', 'de' => 'E-Commerce'],
                'items' => [
                    'en' => ['Shopify', 'Shopify Apps', 'Liquid Templates', 'Store Customization'],
                    'de' => ['Shopify', 'Shopify-Apps', 'Liquid-Templates', 'Shop-Anpassungen'],
                ],
            ],
            [
                'icon' => 'fas fa-robot',
                'name' => ['en' => 'AI & LLM', 'de' => 'KI & LLM'],
                'items' => [
                    'en' => ['LLM API Integration', 'Prompt Engineering', 'AI Product Features', 'Claude Code & Copilot', 'Agentic Workflows'],
                    'de' => ['LLM-API-Integration', 'Prompt Engineering', 'KI-Produktfeatures', 'Claude Code & Copilot', 'Agentische Workflows'],
                ],
            ],
            [
                'icon' => 'fas fa-tools',
                'name' => ['en' => 'Tools & DevOps', 'de' => 'Tools & DevOps'],
                'items' => [
                    'en' => ['Git & GitHub', 'Docker', 'CI/CD', 'Linux', 'AWS'],
                    'de' => ['Git & GitHub', 'Docker', 'CI/CD', 'Linux', 'AWS'],
                ],
            ],
        ];
    }

    /**
     * Case studies start as unpublished drafts built only from the card descriptions.
     * Add real details, screenshots and outcomes in the admin before publishing.
     */
    private function projects(): array
    {
        return [
            [
                'slug' => 'ai-powered-features',
                'is_featured' => true,
                'icon' => 'fas fa-brain',
                'accent' => 'cyan',
                'tags' => ['Laravel', 'LLM APIs', 'Prompt Engineering', 'Queues'],
                'title' => ['en' => 'AI-Powered Features', 'de' => 'KI-gestützte Features'],
                'category' => ['en' => 'AI Engineering', 'de' => 'KI-Engineering'],
                'summary' => [
                    'en' => 'LLM-driven features built into production Laravel applications, with prompt design, queued processing for long requests, and guardrails for reliability and cost.',
                    'de' => 'LLM-gestützte Features in produktiven Laravel-Anwendungen, mit Prompt-Design, Queue-Verarbeitung für lange Anfragen und Leitplanken für Zuverlässigkeit und Kosten.',
                ],
                'challenge' => [
                    'en' => 'Bring large language models into production Laravel applications while keeping them fast, reliable and affordable.',
                    'de' => 'Große Sprachmodelle in produktive Laravel-Anwendungen bringen und dabei schnell, zuverlässig und bezahlbar halten.',
                ],
                'approach' => [
                    'en' => 'Model calls run in queued jobs with explicit timeouts and retries, prompts are designed and versioned like code, and outputs are validated before they are used.',
                    'de' => 'Modellaufrufe laufen in Queue-Jobs mit festen Timeouts und Retries, Prompts werden wie Code entworfen und versioniert, und Ausgaben werden vor der Verwendung validiert.',
                ],
                'body' => ['en' => '<h2>Overview</h2><p>Add the full story here: the product context, the features you built, screenshots, and what changed for users.</p>'],
            ],
            [
                'slug' => 'e-commerce-platform',
                'icon' => 'fas fa-bag-shopping',
                'accent' => 'sky',
                'tags' => ['Laravel', 'Shopify', 'PHP'],
                'title' => ['en' => 'E-commerce Platform', 'de' => 'E-Commerce-Plattform'],
                'category' => ['en' => 'E-commerce', 'de' => 'E-Commerce'],
                'summary' => [
                    'en' => 'A full-featured e-commerce solution built with Laravel and Shopify integration. Includes custom storefront, payment processing, and inventory management.',
                    'de' => 'Eine umfassende E-Commerce-Lösung mit Laravel und Shopify-Integration, inklusive individueller Storefront, Zahlungsabwicklung und Lagerverwaltung.',
                ],
                'body' => ['en' => '<h2>Overview</h2><p>Add the full story here: the client, the problem, your role, screenshots, and the results.</p>'],
            ],
            [
                'slug' => 'shopify-app',
                'icon' => 'fab fa-shopify',
                'accent' => 'emerald',
                'tags' => ['Laravel', 'Shopify API', 'PHP', 'REST API'],
                'title' => ['en' => 'Shopify App', 'de' => 'Shopify-App'],
                'category' => ['en' => 'Shopify', 'de' => 'Shopify'],
                'summary' => [
                    'en' => 'Custom Shopify application built with Laravel and Shopify API integration. Features include product management, order processing, and automated workflows for e-commerce stores.',
                    'de' => 'Individuelle Shopify-App mit Laravel und Shopify-API-Integration, mit Produktverwaltung, Bestellabwicklung und automatisierten Workflows für Onlineshops.',
                ],
                'body' => ['en' => '<h2>Overview</h2><p>Add the full story here: what the app does, who uses it, how it integrates with Shopify, and screenshots.</p>'],
            ],
            [
                'slug' => 'financial-app',
                'icon' => 'fas fa-chart-pie',
                'accent' => 'violet',
                'tags' => ['Laravel', 'PHP', 'MySQL', 'Payment Gateway'],
                'title' => ['en' => 'Financial App', 'de' => 'Finanz-App'],
                'category' => ['en' => 'FinTech', 'de' => 'FinTech'],
                'summary' => [
                    'en' => 'Comprehensive financial management application built with Laravel. Features include transaction tracking, budget management, financial reporting, and secure payment processing.',
                    'de' => 'Umfassende Finanzverwaltungs-App mit Laravel, mit Transaktionsverfolgung, Budgetverwaltung, Finanzberichten und sicherer Zahlungsabwicklung.',
                ],
                'body' => ['en' => '<h2>Overview</h2><p>Add the full story here: the users, the core workflows, security considerations, screenshots, and outcomes.</p>'],
            ],
        ];
    }
}
