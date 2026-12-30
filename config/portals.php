<?php

/*
|--------------------------------------------------------------------------
| Portals
|--------------------------------------------------------------------------
|
| Each role in LIConnect has its own portal with a sidebar menu. A menu item
| is highlighted when the current route matches its `active` pattern
| (defaults to the item's route name).
|
| `search` is where the topbar search box sends its query (as ?q=).
|
*/

return [

    'student' => [
        'label' => 'Student Portal',
        'search' => ['route' => 'student.companies.index', 'placeholder' => 'Search companies, positions or skills…'],
        'menu' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'student.dashboard'],
            ['label' => 'Find Companies', 'icon' => 'search', 'route' => 'student.companies.index', 'active' => 'student.companies.*'],
            ['label' => 'My Applications', 'icon' => 'send', 'route' => 'student.applications.index', 'active' => 'student.applications.*'],
            ['label' => 'Resume & Letters', 'icon' => 'file', 'route' => 'student.documents.index', 'active' => 'student.documents.*'],
            ['label' => 'Daily Logbook', 'icon' => 'book', 'route' => 'student.logbook.index', 'active' => 'student.logbook.*'],
            ['label' => 'Progress Reports', 'icon' => 'chart', 'route' => 'student.reports.index', 'active' => 'student.reports.*'],
            ['label' => 'Placement Change', 'icon' => 'repeat', 'route' => 'student.placement-changes.index', 'active' => 'student.placement-changes.*'],
            ['label' => 'My Profile', 'icon' => 'user', 'route' => 'student.profile.edit', 'active' => 'student.profile.*'],
        ],
    ],

    'company' => [
        'label' => 'Company Portal',
        'search' => ['route' => 'company.applications.index', 'placeholder' => 'Search applicants…'],
        'menu' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'company.dashboard'],
            ['label' => 'Company Profile', 'icon' => 'building', 'route' => 'company.profile.edit', 'active' => 'company.profile.*'],
            ['label' => 'Internship Positions', 'icon' => 'briefcase', 'route' => 'company.positions.index', 'active' => 'company.positions.*'],
            ['label' => 'Applications', 'icon' => 'users', 'route' => 'company.applications.index', 'active' => 'company.applications.*'],
            ['label' => 'Placements', 'icon' => 'check-circle', 'route' => 'company.placements.index', 'active' => 'company.placements.*'],
            ['label' => 'Transfer Requests', 'icon' => 'repeat', 'route' => 'company.transfers.index', 'active' => 'company.transfers.*'],
            // No dedicated settings screen in the design yet; account settings live on the profile page.
            ['label' => 'Settings', 'icon' => 'settings', 'route' => 'company.profile.edit', 'active' => 'company.settings.*'],
        ],
    ],

    'supervisor' => [
        'label' => 'Supervisor Portal',
        'search' => ['route' => 'supervisor.interns.index', 'placeholder' => 'Search interns…'],
        'menu' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'supervisor.dashboard'],
            ['label' => 'My Interns', 'icon' => 'users', 'route' => 'supervisor.interns.index', 'active' => 'supervisor.interns.*'],
            ['label' => 'Logbook Verification', 'icon' => 'book', 'route' => 'supervisor.logbook.index', 'active' => 'supervisor.logbook.*'],
            ['label' => 'Performance Evaluation', 'icon' => 'star', 'route' => 'supervisor.evaluations.index', 'active' => 'supervisor.evaluations.*'],
            ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'supervisor.notifications.index', 'active' => 'supervisor.notifications.*'],
            ['label' => 'Evaluation Visit', 'icon' => 'calendar', 'route' => 'supervisor.visits.index', 'active' => 'supervisor.visits.*'],
            ['label' => 'My Profile', 'icon' => 'user', 'route' => 'supervisor.profile.edit', 'active' => 'supervisor.profile.*'],
        ],
    ],

    'lecturer' => [
        'label' => 'Lecturer Portal',
        'search' => ['route' => 'lecturer.students.index', 'placeholder' => 'Search students, matric no. or company…'],
        'menu' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'lecturer.dashboard'],
            ['label' => 'My Students', 'icon' => 'users', 'route' => 'lecturer.students.index', 'active' => 'lecturer.students.*'],
            ['label' => 'Progress Reports', 'icon' => 'chart', 'route' => 'lecturer.reports.index', 'active' => 'lecturer.reports.*'],
            ['label' => 'Change Requests', 'icon' => 'repeat', 'route' => 'lecturer.change-requests.index', 'active' => 'lecturer.change-requests.*'],
            ['label' => 'Supervision Visits', 'icon' => 'map-pin', 'route' => 'lecturer.visits.index', 'active' => 'lecturer.visits.*'],
            ['label' => 'Expense Claims', 'icon' => 'receipt', 'route' => 'lecturer.claims.index', 'active' => 'lecturer.claims.*'],
            ['label' => 'Supervision State', 'icon' => 'clipboard', 'route' => 'lecturer.supervision-state.edit', 'active' => 'lecturer.supervision-state.*'],
            ['label' => 'My Profile', 'icon' => 'user', 'route' => 'lecturer.profile.edit', 'active' => 'lecturer.profile.*'],
        ],
    ],

    'admin' => [
        'label' => 'Admin Console',
        'search' => ['route' => 'admin.users.index', 'placeholder' => 'Search users by name, email or ID…'],
        'menu' => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'admin.dashboard'],
            ['label' => 'User Accounts', 'icon' => 'users', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
            ['label' => 'Companies', 'icon' => 'building', 'route' => 'admin.companies.index', 'active' => ['admin.companies.*', 'admin.company-requests.*']],
            ['label' => 'Supervisor Assignment', 'icon' => 'shield', 'route' => 'admin.assignments.index', 'active' => 'admin.assignments.*'],
            ['label' => 'Placements', 'icon' => 'check-circle', 'route' => 'admin.placements.index', 'active' => 'admin.placements.*'],
            ['label' => 'Placement Changes', 'icon' => 'repeat', 'route' => 'admin.placement-changes.index', 'active' => 'admin.placement-changes.*'],
            ['label' => 'Expense Claims', 'icon' => 'receipt', 'route' => 'admin.claims.index', 'active' => 'admin.claims.*'],
            ['label' => 'Reports', 'icon' => 'chart', 'route' => 'admin.reports.index', 'active' => 'admin.reports.*'],
        ],
    ],

];
