<?php

// config/request-flow.php

return [
    'flow' => [
        'Application Submission' => [
            'role' => 'Applicant',
            'next_status' => 'Secretariat Review',
            'button' => 'Submit Application',
            'method' => 'submitApplication',
            'available_actions' => ['process'],
        ],
        'Secretariat Review' => [
            'role' => 'Secretariat',
            'next_status' => 'Coordinator Review',
            'button' => 'Review Documents',
            'method' => 'reviewDocuments',
            'decision_based' => true,
            'available_actions' => ['approve', 'reject', 'request_info'],
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'request_info' => '#F59E0B',   // Orange
                'rejected' => '#EF4444',       // Red
                'completed' => '#10B981'       // Green
            ]
        ],
        'Coordinator Review' => [
            'role' => 'Coordinator',
            'next_status' => 'Financial Review',
            'button' => 'Review & Validate',
            'method' => 'reviewAndValidate',
            'decision_based' => true,
            'available_actions' => ['validate', 'reject', 'request_info'],
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'request_info' => '#F59E0B',   // Orange
                'rejected' => '#EF4444',       // Red
                'completed' => '#10B981'       // Green
            ]
        ],
        'Financial Review' => [
            'role' => 'Financial Authorities',
            'next_status' => 'Calculation Notes Transmission',
            'button' => 'Validate Calculation Notes',
            'method' => 'validateCalculationNotes',
            'decision_based' => true,
            'available_actions' => ['validate', 'adjust_reject'], // Limited options - no request_info
            'wait_for_all' => true,
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'rejected' => '#EF4444',       // Red
                'completed' => '#10B981'       // Green
            ]
        ],
        'Calculation Notes Transmission' => [
            'role' => 'Secretariat', // Primary role, but Admin also has access via permissions
            'next_status' => 'FO Preparation',
            'button' => 'Transmit Calculation Notes',
            'method' => 'transmitCalculationNotes',
            'available_actions' => ['process'], // Process only
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'completed' => '#10B981'       // Green
            ]
        ],
        'FO Preparation' => [
            'role' => 'DTMF Team',
            'next_status' => 'Transmission to Secretariat',
            'button' => 'Generate FO Document',
            'method' => 'generateFODocument',
            'available_actions' => ['process'], // Process only
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'completed' => '#10B981'       // Green
            ]
        ],
        'Transmission to Secretariat' => [
            'role' => 'Secretariat',
            'next_status' => 'Coordinator Final Validation',
            'button' => 'Write Explanatory Note',
            'method' => 'writeExplanatoryNote',
            'available_actions' => ['process'], // Process only
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'completed' => '#10B981'       // Green
            ]
        ],
        'Coordinator Final Validation' => [
            'role' => 'Coordinator',
            'next_status' => 'Ministerial Review',
            'button' => 'Final Validation',
            'method' => 'finalValidation',
            'decision_based' => true,
            'available_actions' => ['validate', 'reject'], // Limited - can reject (return to Secretariat)
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'rejected' => '#EF4444',       // Red
                'completed' => '#10B981'       // Green
            ]
        ],
        'Ministerial Review' => [
            'role' => 'Minister of Finance',
            'next_status' => 'Title Generation',
            'button' => 'Ministerial Review',
            'method' => 'ministerialReview',
            'decision_based' => true,
            'available_actions' => ['approve', 'reject'], // Limited - no request_info
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'rejected' => '#EF4444',       // Red
                'completed' => '#10B981'       // Green
            ]
        ],
        'Title Generation' => [
            'role' => 'DTMF Director',
            'next_status' => null, // Final stage - no next status
            'button' => 'Issue Certificate',
            'method' => 'issueCertificate',
            'available_actions' => ['process'], // Process only
            'sub_statuses' => [
                'in_progress' => '#3B82F6',    // Blue
                'completed' => '#10B981'       // Green - final completion
            ]
        ],
    ],
    
    // Define roles and their permissions
    'roles' => [
        'Applicant' => [
            'permissions' => ['submit', 'view_status', 'collect'],
        ],
        'Secretariat' => [
            'permissions' => ['verify', 'approve', 'reject', 'request_info', 'print', 'transmit_calculation_notes'],
        ],
        'Coordinator' => [
            'permissions' => ['review', 'annotate', 'approve', 'reject', 'forward'],
        ],
        'DGI' => [
            'permissions' => ['validate_tax', 'approve_tax'],
        ],
        'DGDA' => [
            'permissions' => ['review_customs', 'approve_customs'],
        ],
        'DGRAD' => [
            'permissions' => ['review_admin_revenue', 'approve_admin_revenue'],
        ],
        'DTMF Team' => [
            'permissions' => ['create_schedule', 'generate_fo'],
        ],
        'Minister of Finance' => [
            'permissions' => ['ministerial_review', 'ministerial_approve', 'ministerial_reject'],
        ],
        'DTMF Director' => [
            'permissions' => ['issue_certificate', 'sign_documents', 'final_approval'],
        ],
        'Admin' => [
            'permissions' => ['verify', 'approve', 'reject', 'request_info', 'print', 'transmit_calculation_notes', 'full_access'],
        ],
        'System' => [
            'permissions' => ['automated_routing', 'status_updates', 'notifications'],
        ],
    ],
    
    // Define decision points and their logic
    'decision_points' => [
        'Secretariat Review' => [
            'approve' => 'Coordinator Review',
            'reject' => 'Secretariat Review', // Stay in same stage with rejected status
            'request_info' => 'Secretariat Review', // Stay in same stage with request_info status
        ],
        'Coordinator Review' => [
            'validate' => 'Financial Review',
            'reject' => 'Coordinator Review', // Stay in same stage with rejected status
            'request_info' => 'Coordinator Review', // Stay in same stage with request_info status
        ],
        'Financial Review' => [
            'validate' => 'Calculation Notes Transmission',
            'adjust_reject' => 'Financial Review', // Stay in same stage with rejected status
        ],
        'Coordinator Final Validation' => [
            'validate' => 'Ministerial Review',
            'reject' => 'Coordinator Final Validation', // Stay in same stage with rejected status
        ],
        'Ministerial Review' => [
            'approve' => 'Title Generation',
            'reject' => 'Ministerial Review', // Stay in same stage with rejected status
        ],
    ],
    
    // Define parallel processing groups for Financial Authorities
    'parallel_groups' => [
        'financial_authorities' => [
            'DGI',     // Tax Authority
            'DGDA',    // Customs Authority
            'DGRAD',   // Administrative Revenue Authority
        ],
    ],
    
    // Define color coding for sub-statuses
    'status_colors' => [
        'waiting_info' => '#3B82F6', // Blue
        'reject' => '#EF4444',       // Red
        'approve' => '#10B981',      // Green
        'pending' => '#F59E0B',      // Amber
    ],
];
