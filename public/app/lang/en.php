<?php
/*
 * English texts. Source of every personal fact: docs/02-content-privacy-ethics.md.
 * kk.php and ru.php must have exactly the same keys (checked by tests).
 */
declare(strict_types=1);

return [
    'meta' => [
        'site_name' => 'Talgatbek Abilkhaiyr',
    ],

    'nav' => [
        'skip' => 'Skip to main content',
        'primary' => 'Main navigation',
        'lang_label' => 'Choose language',
        'menu' => 'Menu',
        'theme_dark' => 'Switch to dark theme',
        'theme_light' => 'Switch to light theme',
        'home' => 'Home',
        'education' => 'Education',
        'projects' => 'Projects',
        'interests' => 'Interests',
        'plans' => 'Plans',
        'contact' => 'Contact',
        'privacy' => 'Privacy',
        'login' => 'Log in',
        'private' => 'Private area',
    ],

    'pages' => [
        'home' => [
            'title' => 'Information Systems student at KBTU',
            'description' => 'Personal website of Talgatbek Abilkhaiyr, Information Systems student at Kazakh-British Technical University: education, projects, interests and plans.',
        ],
        'education' => [
            'title' => 'Education',
            'description' => 'Education of Talgatbek Abilkhaiyr: KBTU, School of Information Technology and Engineering, Information Systems, previous schools and completed subjects.',
        ],
        'projects' => [
            'title' => 'Projects and skills',
            'description' => 'Projects and technical skills of Talgatbek Abilkhaiyr, including the Family Budget Tracker web application.',
        ],
        'interests' => [
            'title' => 'Interests and milestones',
            'description' => 'Hobbies and study milestones of Talgatbek Abilkhaiyr: basketball, football and esports.',
        ],
        'plans' => [
            'title' => 'Future plans',
            'description' => 'Future study and career plans of Talgatbek Abilkhaiyr.',
        ],
        'contact' => [
            'title' => 'Contact',
            'description' => 'Contact Talgatbek Abilkhaiyr through GitHub, LinkedIn or a contact form.',
        ],
        'privacy' => [
            'title' => 'Privacy statement',
            'description' => 'How this website handles personal data, cookies and messages.',
        ],
        'login' => [
            'title' => 'Log in',
            'description' => 'Login to the private area of the website.',
        ],
        'private' => [
            'title' => 'Private area',
            'description' => 'Private area for the site owner and the course reviewer.',
        ],
        'notfound' => [
            'title' => 'Page not found',
            'description' => 'The requested page does not exist.',
        ],
        'error' => [
            'title' => 'Something went wrong',
            'description' => 'An unexpected error happened.',
        ],
    ],

    'home' => [
        'greeting' => 'Hi, I am Abilkhaiyr',
        'role' => 'Information Systems student at KBTU, 3rd year',
        'intro' => 'I study at the School of Information Technology and Engineering of Kazakh-British Technical University in Almaty. I like building useful web applications and working with data. On this site you can find my education, my projects, my interests and my plans.',
        'cta_project' => 'See my project',
        'cta_contact' => 'Contact me',
        'path_title' => 'My path',
        'timeline' => [
            ['period' => '2024 – 2028', 'title' => 'Kazakh-British Technical University', 'text' => 'Bachelor\'s programme in Information Systems, School of Information Technology and Engineering (SITE).'],
            ['period' => '2024', 'title' => 'Graduated from school', 'text' => 'Finished grade 11 at Zialy Urpaq school.'],
            ['period' => 'Grades 1 – 10', 'title' => 'School No. 32, Astana', 'text' => 'Where my school education started.'],
        ],
        'explore_title' => 'Explore',
        'cards' => [
            'education' => 'University, previous schools and the subjects I have completed.',
            'projects' => 'Family Budget Tracker and the programming languages I use.',
            'interests' => 'Basketball, football, esports and my study milestones.',
            'plans' => 'Master\'s degree, where I want to live and work.',
        ],
    ],

    'education' => [
        'intro' => 'My study path from school in Astana to university in Almaty.',
        'university_title' => 'University',
        'university_name' => 'Kazakh-British Technical University (KBTU), Almaty',
        'school_label' => 'School',
        'school_value' => 'School of Information Technology and Engineering (SITE)',
        'major_label' => 'Major',
        'major_value' => 'Information Systems',
        'years_label' => 'Years',
        'years_value' => '2024 – 2028 (now in the 3rd year)',
        'schools_title' => 'Previous schools',
        'schools' => [
            ['name' => 'School No. 32, Astana', 'text' => 'Grades 1 – 10.'],
            ['name' => 'Zialy Urpaq school', 'text' => 'Grade 11. Graduated in 2024.'],
        ],
        'subjects_title' => 'Completed subjects',
        'subjects_intro' => 'A selection of university courses I have already completed.',
        'subjects' => [
            ['name' => 'Object-Oriented Programming', 'text' => 'Classes and objects, encapsulation, inheritance, polymorphism and interfaces; building programs from reusable parts.'],
            ['name' => 'Web Development', 'text' => 'Building web pages and applications with HTML, CSS and JavaScript, and how the browser and the server communicate over HTTP.'],
            ['name' => 'Algorithms and Data Structures', 'text' => 'Arrays, lists, stacks, queues, trees, graphs and hash tables; sorting and searching; estimating the complexity of an algorithm.'],
            ['name' => 'Databases', 'text' => 'The relational model, SQL queries, database design and normalisation, and transactions.'],
            ['name' => 'Introduction to Machine Learning', 'text' => 'Main ideas of supervised and unsupervised learning, regression and classification models, and how to evaluate a model.'],
            ['name' => 'IT Audit', 'text' => 'How organisations check their IT systems: controls, risks, information security and compliance with standards.'],
        ],
    ],

    'projects' => [
        'intro' => 'Things I have built and the tools I work with.',
        'project_title' => 'Family Budget Tracker',
        'project_badge' => 'Team project',
        'project_text' => 'A web application that helps a family plan and control its household budget. I built it together with a team of friends.',
        'features_title' => 'Main features',
        'features' => [
            'Income and expense transactions with a monthly overview',
            'Monthly budgets and savings goals',
            'Purchase requests that family members can approve',
            'Reports with CSV export',
            'Admin and Member roles for family members',
            'Interface in Kazakh, Russian and English',
        ],
        'stack_title' => 'Technologies',
        'stack' => 'React + TypeScript, FastAPI (Python), SQLAlchemy, PostgreSQL, Docker',
        'link' => 'Source code on GitHub',
        'skills_title' => 'Skills',
        'skills_languages' => 'Programming languages',
        'skills_tools' => 'Tools',
        'this_site_title' => 'This website',
        'this_site_text' => 'Built for the Software Engineering course with an AI coding assistant: plain PHP, hand-written CSS, three languages, a real login and automated tests.',
    ],

    'interests' => [
        'intro' => 'What I enjoy outside of my studies.',
        'hobbies_title' => 'Hobbies',
        'team_label' => 'Favourite teams',
        'players_label' => 'Favourite players',
        'team_one_label' => 'Favourite team',
        'player_one_label' => 'Favourite player',
        'basketball' => 'Basketball',
        'football' => 'Football',
        'esports' => 'Esports — Counter-Strike 2',
        'milestones_title' => 'Milestones',
        'milestones' => [
            ['period' => '2024', 'text' => 'Graduated from school.'],
            ['period' => '2024', 'text' => 'Started the Information Systems programme at KBTU.'],
            ['period' => '2026', 'text' => 'Built the Family Budget Tracker web application with a team of friends.'],
            ['period' => '2026', 'text' => 'Built and published this personal website in three languages.'],
        ],
    ],

    'plans' => [
        'intro' => 'Where I want to be after I finish my bachelor\'s degree in 2028.',
        'items' => [
            ['title' => 'Master\'s degree', 'text' => 'I want to continue my education and enrol in a master\'s programme at a university.'],
            ['title' => 'Moving', 'text' => 'I would like to live and work in Astana or in Europe.'],
            ['title' => 'Career', 'text' => 'I want to find a good job in my field and keep growing as a specialist.'],
        ],
    ],

    'contact' => [
        'intro' => 'The best way to reach me is a message through this form or my professional profiles. I do not publish my phone number or personal email.',
        'links_title' => 'Profiles',
        'github_text' => 'Code and projects',
        'linkedin_text' => 'Professional profile',
        'form_title' => 'Send a message',
        'name' => 'Your name',
        'email' => 'Your email',
        'email_hint' => 'Only used to reply to you.',
        'message' => 'Message',
        'website' => 'Leave this field empty',
        'send' => 'Send message',
        'required' => 'required',
        'success' => 'Thank you! Your message has been sent.',
        'error_summary' => 'Please correct the errors below.',
        'privacy_note' => 'Your name, email and message are stored only so that I can reply, and are deleted after 12 months at the latest.',
        'privacy_link' => 'Read the privacy statement',
        'errors' => [
            'name_required' => 'Please enter your name.',
            'name_length' => 'The name must be from {min} to {max} characters long.',
            'email_required' => 'Please enter your email address.',
            'email_invalid' => 'Please enter a valid email address, for example name@example.com.',
            'message_required' => 'Please write a message.',
            'message_length' => 'The message must be from {min} to {max} characters long.',
            'csrf' => 'Your session has expired. Please send the form again.',
            'rate' => 'Too many messages. Please try again in a few minutes.',
            'unavailable' => 'Sorry, sending messages is temporarily unavailable. Please contact me on LinkedIn.',
        ],
    ],

    'privacy' => [
        'intro' => 'Last updated: 26 November 2026. This statement explains which data this website handles and why.',
        'sections' => [
            ['title' => 'What I publish about myself', 'text' => 'Only information I am comfortable sharing: my name, studies, schools, project, interests and plans. I do not publish my phone number, home address, ID numbers, grades or documents.'],
            ['title' => 'Contact form', 'text' => 'When you send a message, your name, email address and message are stored in the website database. Only I can read them. They are used only to reply to you and are deleted after 12 months at the latest. To stop spam, a one-way coded form (keyed hash) of your IP address is kept for 24 hours.'],
            ['title' => 'Cookies', 'text' => 'The site uses only necessary cookies: "lang" remembers your language for one year, and a session cookie is used for the contact form and the login. Your light or dark theme choice is saved only in your browser. There are no advertising or analytics cookies.'],
            ['title' => 'Third parties', 'text' => 'The site does not use trackers, external fonts or social media widgets. The hosting provider InfinityFree processes technical server logs (such as IP addresses) to run the service.'],
            ['title' => 'Your rights', 'text' => 'You can ask me to show or delete a message you sent. Write to me through the contact form or LinkedIn.'],
            ['title' => 'Private area', 'text' => 'Some content is only for logged-in users (the site owner and the course reviewer). It is protected by a password login and is not stored in the public source code. Failed login attempts are recorded as one-way coded usernames and IP addresses and deleted after 24 hours.'],
        ],
    ],

    'login' => [
        'intro' => 'This area is only for the site owner and the course reviewer.',
        'username' => 'Username',
        'password' => 'Password',
        'submit' => 'Log in',
        'error_invalid' => 'Wrong username or password.',
        'error_rate' => 'Too many failed attempts. Please try again in 15 minutes.',
        'error_csrf' => 'Your session has expired. Please try again.',
        'error_unavailable' => 'Login is temporarily unavailable. Please try again later.',
        'logged_out' => 'You have logged out.',
        'timeout' => 'For your security, you will be logged out after 30 minutes without activity.',
    ],

    'private' => [
        'logged_in_as' => 'Logged in as {name} ({role})',
        'role_owner' => 'owner',
        'role_reviewer' => 'reviewer',
        'logout' => 'Log out',
        'sections_label' => 'Sections',
        'cv' => 'Detailed CV',
        'notes' => 'Study notes and plans',
        'contacts' => 'Private contacts',
        'drafts' => 'Project drafts',
        'messages' => 'Messages from visitors',
        'no_messages' => 'There are no messages yet.',
        'message_from' => 'From {name} ({email}), {date}, language: {lang}',
        'delete' => 'Delete',
        'deleted' => 'The message has been deleted.',
        'missing_content' => 'The private content file has not been uploaded to the server yet.',
    ],

    'notfound' => [
        'text' => 'Sorry, this page does not exist. It may have been moved, or the address may contain a typo.',
        'back' => 'Go to the home page',
    ],

    'error' => [
        'h1' => 'Something went wrong',
        'text' => 'An unexpected error happened on the server. Please try again later.',
        'back' => 'Go to the home page',
    ],

    'footer' => [
        'note' => 'Built with an AI coding assistant for the Software Engineering course.',
    ],
];
