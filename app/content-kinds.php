<?php
declare(strict_types=1);

/**
 * The lists an owner fills in besides projects. Each kind describes its table,
 * page and form, so that one set of code can list, save, move, hide and delete them all.
 *
 * Field types: line (one line), text (long text), choice, month, year, icon, switch, category.
 */

const EXPERIENCE_TYPES = [
    'employment' => 'Employment', 'internship' => 'Internship', 'freelance' => 'Freelance',
    'volunteer' => 'Volunteer', 'academic' => 'Academic project',
];

// Offered while typing. Nothing here is ever added by itself.
const SKILL_CATEGORY_IDEAS = ['Communication', 'Design', 'Frameworks', 'Languages', 'Management', 'Marketing', 'Media production', 'Office tools', 'Programming', 'Research', 'Teaching', 'Tools'];
const SKILL_IDEAS = [
    'Accounting', 'Adobe Illustrator', 'Adobe Photoshop', 'Adobe Premiere Pro', 'AutoCAD', 'Blender', 'Bookkeeping', 'Bootstrap', 'C#', 'C++', 'Canva', 'Carpentry', 'Copywriting', 'CSS',
    'Customer service', 'Data analysis', 'Docker', 'Event planning', 'Excel', 'Figma', 'First aid', 'Flutter', 'Git', 'Google Analytics', 'Google Workspace', 'Graphic design', 'HTML', 'Illustration',
    'Java', 'JavaScript', 'Kotlin', 'Laravel', 'Lesson planning', 'Linux', 'Microsoft Word', 'MySQL', 'Networking', 'Node.js', 'Photography', 'PHP', 'PostgreSQL', 'PowerPoint', 'Project management',
    'Proofreading', 'Public speaking', 'Python', 'React', 'Sales', 'SEO', 'SketchUp', 'Social media', 'SQL', 'Swift', 'Teaching', 'Translation', 'TypeScript', 'UI design', 'Unity', 'User research',
    'Video editing', 'Vue', 'WordPress', 'Writing',
];

const CONTENT_KINDS = [
    'experience' => [
        'table' => 'experiences', 'page' => 'experience', 'name' => 'title', 'noun' => 'experience', 'icon' => 'briefcase',
        'fields' => [
            'title' => ['type' => 'line', 'label' => 'Title', 'max' => 150, 'required' => 'Enter your title, such as Event coordinator.'],
            'type' => ['type' => 'choice', 'label' => 'Type', 'options' => ['' => 'Choose a type'] + EXPERIENCE_TYPES, 'required' => 'Choose what kind of experience this is.',
                'hint' => 'Visitors see this label. School work is always shown as academic.'],
            'organization' => ['type' => 'line', 'label' => 'Organization', 'max' => 150, 'hint' => 'The company, school, client, or group.'],
            'location' => ['type' => 'line', 'label' => 'Location', 'max' => 150],
            'start_date' => ['type' => 'month', 'label' => 'Start'],
            'is_current' => ['type' => 'switch', 'label' => 'I still do this'],
            'end_date' => ['type' => 'month', 'label' => 'End'],
            'description' => ['type' => 'text', 'label' => 'Description', 'max' => 5000],
            'responsibilities' => ['type' => 'text', 'label' => 'Responsibilities', 'max' => 5000, 'hint' => 'One per line.'],
            'achievements' => ['type' => 'text', 'label' => 'Achievements', 'max' => 5000, 'hint' => 'One per line. Use only numbers you can support.'],
        ],
    ],
    'education' => [
        'table' => 'education', 'page' => 'education', 'name' => 'institution', 'noun' => 'education', 'icon' => 'graduation-cap',
        'fields' => [
            'institution' => ['type' => 'line', 'label' => 'Institution', 'max' => 150, 'required' => 'Enter the name of the school or training center.'],
            'program' => ['type' => 'line', 'label' => 'Program', 'max' => 150, 'hint' => 'For example: Bachelor of Science, Certificate course.'],
            'field' => ['type' => 'line', 'label' => 'Field of study', 'max' => 150],
            'location' => ['type' => 'line', 'label' => 'Location', 'max' => 150],
            'start_year' => ['type' => 'year', 'label' => 'Start year'],
            'graduation_year' => ['type' => 'year', 'label' => 'Graduation year', 'hint' => 'If you are still studying, use the year you expect to finish.'],
            'description' => ['type' => 'text', 'label' => 'Description', 'max' => 5000],
            'coursework' => ['type' => 'text', 'label' => 'Coursework', 'max' => 5000, 'hint' => 'One course per line.'],
            'distinctions' => ['type' => 'text', 'label' => 'Distinctions', 'max' => 5000, 'hint' => 'Awards, honors, or scholarships, one per line.'],
        ],
    ],
    'service' => [
        'table' => 'services', 'page' => 'services', 'name' => 'title', 'noun' => 'service', 'icon' => 'handshake',
        'fields' => [
            'title' => ['type' => 'line', 'label' => 'Title', 'max' => 150, 'required' => 'Enter what you offer, such as Logo design.'],
            'description' => ['type' => 'text', 'label' => 'Description', 'max' => 600, 'rows' => 4, 'hint' => 'What does someone get, and who is it for?'],
            'icon' => ['type' => 'icon', 'label' => 'Icon'],
        ],
    ],
    'category' => [
        'table' => 'skill_categories', 'page' => 'skills', 'name' => 'name', 'noun' => 'category', 'icon' => 'folder',
        'fields' => [
            'name' => ['type' => 'line', 'label' => 'Name', 'max' => 150, 'required' => 'Name this group of skills, such as Tools.', 'suggest' => SKILL_CATEGORY_IDEAS],
        ],
    ],
    'skill' => [
        'table' => 'skills', 'page' => 'skills', 'name' => 'name', 'noun' => 'skill', 'icon' => 'wrench',
        'fields' => [
            'name' => ['type' => 'line', 'label' => 'Name', 'max' => 150, 'required' => 'Enter one skill, such as Photography.', 'suggest' => SKILL_IDEAS],
            'category_id' => ['type' => 'category', 'label' => 'Category'],
            'icon' => ['type' => 'icon', 'label' => 'Icon'],
        ],
    ],
];

/** Which kinds each page manages. The first one is used when the address names none. */
const CONTENT_PAGES = ['skills' => ['category', 'skill'], 'experience' => ['experience'], 'education' => ['education'], 'services' => ['service']];

/** More than anyone needs. It stops a script from filling the database. */
const CONTENT_LIMIT = 100;

/** Icons an owner can pick, with the name a screen reader says. */
const ICON_CHOICES = [
    'code' => 'Code', 'terminal-window' => 'Terminal', 'brackets-curly' => 'Brackets', 'database' => 'Database', 'cloud' => 'Cloud', 'hard-drives' => 'Servers',
    'cpu' => 'Computer chip', 'robot' => 'Robot', 'desktop' => 'Computer', 'device-mobile' => 'Phone screen', 'git-branch' => 'Branch', 'bug' => 'Bug',
    'shield-check' => 'Shield', 'globe' => 'Globe', 'layout' => 'Layout', 'palette' => 'Palette', 'paint-brush' => 'Brush', 'pen-nib' => 'Pen',
    'pencil-simple' => 'Pencil', 'figma-logo' => 'Figma', 'image' => 'Picture', 'camera' => 'Camera', 'video-camera' => 'Video camera', 'film-strip' => 'Film',
    'microphone' => 'Microphone', 'music-notes' => 'Music', 'cube' => 'Cube', 'text-aa' => 'Letters', 'translate' => 'Translation', 'newspaper' => 'Newspaper',
    'megaphone' => 'Megaphone', 'chart-line' => 'Line chart', 'chart-bar' => 'Bar chart', 'table' => 'Table', 'calculator' => 'Calculator', 'currency-circle-dollar' => 'Money',
    'presentation-chart' => 'Presentation', 'chalkboard-teacher' => 'Teaching', 'book-open' => 'Book', 'certificate' => 'Certificate', 'lightbulb' => 'Light bulb', 'target' => 'Target',
    'users' => 'People', 'handshake' => 'Handshake', 'heart' => 'Heart', 'first-aid' => 'First aid', 'stethoscope' => 'Stethoscope', 'scales' => 'Scales',
    'wrench' => 'Wrench', 'hammer' => 'Hammer', 'plug' => 'Plug', 'gear' => 'Gear', 'house-line' => 'House', 'buildings' => 'Buildings',
    'storefront' => 'Shop', 'shopping-cart' => 'Shopping cart', 'fork-knife' => 'Food', 'scissors' => 'Scissors', 'plant' => 'Plant', 'truck' => 'Truck',
    'car' => 'Car', 'airplane' => 'Airplane', 'calendar' => 'Calendar', 'rocket' => 'Rocket', 'puzzle-piece' => 'Puzzle piece',
];
