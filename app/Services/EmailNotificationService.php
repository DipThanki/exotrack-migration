<?php

namespace App\Services;

use App\Models\User;
use App\Models\Request;
use App\Models\SchedulingSheet;
use App\Mail\RequestNotificationMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class EmailNotificationService
{
    /**
     * Role mappings for notification recipients
     */
    const ROLE_GROUPS = [
        'all_coordinators' => ['Coordinator'],
        'all_secretariat' => ['Secretariat'],
        'all_dtmf_team' => ['DTMF Team', 'DTMF Assistant', 'DTMF Officers', 'DTMF Delegate'],
        'all_tax_authorities' => ['DGI', 'DGDA', 'DGEAD', 'Financial Authorities'],
        'ministers_office' => ['Minister of Finance', 'Fiscal Advisor', 'Chief of Staff']
    ];

    /**
     * Send notification when application is submitted
     */
    public static function onApplicationSubmitted(Request $request)
    {
        try {
            // Notify Applicant
            if ($request->user) {
                self::sendNotification(
                    [$request->user],
                    'application_received',
                    $request,
                    'Confirmation de réception de votre demande',
                    'Votre demande d\'exonération fiscale a été reçue et est en cours de traitement.'
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send application submitted notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when Secretariat reviews
     */
    public static function onSecretariatReview(Request $request, string $action, string $comment = null)
    {
        try {
            switch ($action) {
                case 'approve':
                    // Notify Applicant
                    if ($request->user) {
                        self::sendNotification(
                            [$request->user],
                            'secretariat_approved',
                            $request,
                            'Demande approuvée par le Secrétariat',
                            'Votre demande a été approuvée par le Secrétariat et transférée au Coordinateur pour révision.',
                            $comment
                        );
                    }

                    // Notify All Coordinators
                    $coordinators = self::getUsersByRoles(['Coordinator']);
                    if (!empty($coordinators)) {
                        self::sendNotification(
                            $coordinators,
                            'new_file_for_coordinator',
                            $request,
                            'Nouveau dossier à réviser',
                            'Un nouveau dossier d\'exonération fiscale nécessite votre révision et validation.',
                            $comment
                        );
                    }
                    break;

                case 'reject':
                    // Notify Applicant
                    if ($request->user) {
                        self::sendNotification(
                            [$request->user],
                            'secretariat_rejected',
                            $request,
                            'Demande rejetée par le Secrétariat',
                            'Votre demande d\'exonération fiscale a été rejetée par le Secrétariat.',
                            $comment
                        );
                    }
                    break;

                case 'request_info':
                    // Notify Applicant
                    if ($request->user) {
                        self::sendNotification(
                            [$request->user],
                            'more_info_needed',
                            $request,
                            'Informations supplémentaires requises',
                            'Le Secrétariat nécessite des informations supplémentaires pour traiter votre demande.',
                            $comment
                        );
                    }
                    break;
            }
        } catch (\Exception $e) {
            Log::error('Failed to send secretariat review notification', [
                'request_id' => $request->id,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when Coordinator reviews
     */
    public static function onCoordinatorReview(Request $request, string $action, string $comment = null)
    {
        try {
            switch ($action) {
                case 'validate':
                    // Notify Applicant
                    if ($request->user) {
                        self::sendNotification(
                            [$request->user],
                            'coordinator_approved',
                            $request,
                            'Dossier validé par le Coordinateur',
                            'Votre dossier a été validé par le Coordinateur et envoyé aux autorités fiscales pour révision.',
                            $comment
                        );
                    }
                    break;

                case 'reject':
                    // Notify All Secretariat
                    $secretariat = self::getUsersByRoles(['Secretariat']);
                    if (!empty($secretariat)) {
                        self::sendNotification(
                            $secretariat,
                            'coordinator_rejected_file',
                            $request,
                            'Dossier rejeté par le Coordinateur',
                            'Un dossier a été rejeté par le Coordinateur et nécessite une révision.',
                            $comment
                        );
                    }

                    // Notify Applicant
                    if ($request->user) {
                        self::sendNotification(
                            [$request->user],
                            'coordinator_rejected',
                            $request,
                            'Demande rejetée par le Coordinateur',
                            'Votre demande d\'exonération fiscale a été rejetée par le Coordinateur.',
                            $comment
                        );
                    }
                    break;

                case 'request_info':
                    // Notify All Secretariat
                    $secretariat = self::getUsersByRoles(['Secretariat']);
                    if (!empty($secretariat)) {
                        self::sendNotification(
                            $secretariat,
                            'coordinator_needs_clarification',
                            $request,
                            'Clarification demandée par le Coordinateur',
                            'Le Coordinateur nécessite des clarifications sur un dossier.',
                            $comment
                        );
                    }
                    break;
            }
        } catch (\Exception $e) {
            Log::error('Failed to send coordinator review notification', [
                'request_id' => $request->id,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when all Tax Authorities finish their review
     */
    public static function onAllTaxAuthoritiesFinish(Request $request)
    {
        try {
            // Notify All DTMF Team
            $dtmfTeam = self::getUsersByRoles(['DTMF Team', 'DTMF Assistant', 'DTMF Officers', 'DTMF Delegate']);
            if (!empty($dtmfTeam)) {
                self::sendNotification(
                    $dtmfTeam,
                    'ready_fo_creation',
                    $request,
                    'Prêt pour la création de la feuille de programmation',
                    'Toutes les autorités fiscales ont approuvé le dossier. Il est maintenant prêt pour la création de la feuille de programmation (FO).'
                );
            }

            // Notify All Coordinators
            $coordinators = self::getUsersByRoles(['Coordinator']);
            if (!empty($coordinators)) {
                self::sendNotification(
                    $coordinators,
                    'all_authorities_approved',
                    $request,
                    'Toutes les autorités ont approuvé le dossier',
                    'Toutes les autorités fiscales ont approuvé le dossier et il progresse vers l\'étape suivante.'
                );
            }

            // Notify All Secretariat
            $secretariat = self::getUsersByRoles(['Secretariat']);
            if (!empty($secretariat)) {
                self::sendNotification(
                    $secretariat,
                    'all_authorities_approved',
                    $request,
                    'Toutes les autorités ont approuvé le dossier',
                    'Toutes les autorités fiscales ont approuvé le dossier et il progresse vers l\'étape suivante.'
                );
            }

            // Notify Applicant
            if ($request->user) {
                self::sendNotification(
                    [$request->user],
                    'file_next_step',
                    $request,
                    'Votre dossier progresse vers l\'étape suivante',
                    'Toutes les autorités fiscales ont approuvé votre demande. Votre dossier progresse maintenant vers l\'étape suivante du processus.'
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send all tax authorities finish notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when FO (Scheduling Sheet) is created
     */
    public static function onFoCreated(Request $request, SchedulingSheet $schedulingSheet = null)
    {
        try {
            // Notify Coordinator
            $coordinators = self::getUsersByRoles(['Coordinator']);
            if (!empty($coordinators)) {
                self::sendNotification(
                    $coordinators,
                    'fo_document_created',
                    $request,
                    'Document FO créé',
                    'Le document de feuille de programmation (FO) a été créé et est disponible pour révision.',
                    null,
                    $schedulingSheet
                );
            }

            // Notify Secretariat
            $secretariat = self::getUsersByRoles(['Secretariat']);
            if (!empty($secretariat)) {
                self::sendNotification(
                    $secretariat,
                    'fo_document_created',
                    $request,
                    'Document FO créé',
                    'Le document de feuille de programmation (FO) a été créé.',
                    null,
                    $schedulingSheet
                );
            }

            // Notify Applicant
            if ($request->user) {
                self::sendNotification(
                    [$request->user],
                    'file_in_fo_document',
                    $request,
                    'Votre dossier est dans le document FO',
                    'Votre dossier a été inclus dans le document de feuille de programmation (FO) et progresse vers l\'approbation finale.',
                    null,
                    $schedulingSheet
                );
            }

            // Notify Tax Authorities
            $taxAuthorities = self::getUsersByRoles(['DGI', 'DGDA', 'DGEAD', 'Financial Authorities']);
            if (!empty($taxAuthorities)) {
                self::sendNotification(
                    $taxAuthorities,
                    'fo_document_with_approvals',
                    $request,
                    'Document FO créé avec vos approbations',
                    'Le document de feuille de programmation (FO) a été créé en incluant vos approbations.',
                    null,
                    $schedulingSheet
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send FO created notification', [
                'request_id' => $request->id,
                'scheduling_sheet_id' => $schedulingSheet->id ?? null,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when explanatory note is ready
     */
    public static function onExplanatoryNoteReady(Request $request, SchedulingSheet $schedulingSheet = null)
    {
        try {
            // Notify Coordinator
            $coordinators = self::getUsersByRoles(['Coordinator']);
            if (!empty($coordinators)) {
                self::sendNotification(
                    $coordinators,
                    'review_explanatory_note',
                    $request,
                    'Veuillez réviser la note explicative',
                    'La note explicative pour le document FO est prête et nécessite votre révision et validation finale.',
                    null,
                    $schedulingSheet
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send explanatory note ready notification', [
                'request_id' => $request->id,
                'scheduling_sheet_id' => $schedulingSheet->id ?? null,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when a request is rejected during ministerial review
     */
    public static function onMinisterialRejection(Request $request, $approval, SchedulingSheet $schedulingSheet = null, string $comment = null)
    {
        try {
            // Notify Applicant
            if ($request->user) {
                $reviewerTypeDisplay = $approval->reviewerTypeDisplay ?? 'Ministerial Review';
                self::sendNotification(
                    [$request->user],
                    'ministerial_rejected',
                    $request,
                    'Demande rejetée lors de la révision ministérielle',
                    "Votre demande d'exonération fiscale a été rejetée lors de l'étape: {$reviewerTypeDisplay}.",
                    $comment,
                    $schedulingSheet
                );
            }

            // Notify Secretariat
            $secretariat = self::getUsersByRoles(['Secretariat']);
            if (!empty($secretariat)) {
                $reviewerTypeDisplay = $approval->reviewerTypeDisplay ?? 'Ministerial Review';
                self::sendNotification(
                    $secretariat,
                    'request_rejected_ministerial',
                    $request,
                    'Demande rejetée lors de la révision ministérielle',
                    "Une demande a été rejetée lors de l'étape: {$reviewerTypeDisplay}.",
                    $comment,
                    $schedulingSheet
                );
            }

            // Notify Coordinator
            $coordinators = self::getUsersByRoles(['Coordinator']);
            if (!empty($coordinators)) {
                $reviewerTypeDisplay = $approval->reviewerTypeDisplay ?? 'Ministerial Review';
                self::sendNotification(
                    $coordinators,
                    'request_rejected_ministerial',
                    $request,
                    'Demande rejetée lors de la révision ministérielle',
                    "Une demande a été rejetée lors de l'étape: {$reviewerTypeDisplay}.",
                    $comment,
                    $schedulingSheet
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send ministerial rejection notification', [
                'request_id' => $request->id,
                'reviewer_type' => $approval->reviewer_type ?? 'unknown',
                'scheduling_sheet_id' => $schedulingSheet->id ?? null,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when Coordinator sends to Minister
     */
    public static function onCoordinatorSendsToMinister(Request $request, SchedulingSheet $schedulingSheet = null)
    {
        try {
            // Notify Minister's Office
            $ministersOffice = self::getUsersByRoles(['Minister of Finance', 'Fiscal Advisor', 'Chief of Staff']);
            if (!empty($ministersOffice)) {
                self::sendNotification(
                    $ministersOffice,
                    'new_file_minister_decision',
                    $request,
                    'Nouveau dossier pour décision ministérielle',
                    'Un nouveau dossier d\'exonération fiscale nécessite une décision ministérielle.',
                    null,
                    $schedulingSheet
                );
            }

            // Notify Secretariat
            $secretariat = self::getUsersByRoles(['Secretariat']);
            if (!empty($secretariat)) {
                self::sendNotification(
                    $secretariat,
                    'file_sent_to_minister',
                    $request,
                    'Dossier envoyé au Ministre',
                    'Le dossier a été envoyé au Ministre pour décision finale.',
                    null,
                    $schedulingSheet
                );
            }

            // Notify Applicant
            if ($request->user) {
                self::sendNotification(
                    [$request->user],
                    'file_with_minister',
                    $request,
                    'Votre dossier est chez le Ministre',
                    'Votre dossier d\'exonération fiscale a été transmis au Ministre pour décision finale.',
                    null,
                    $schedulingSheet
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send coordinator sends to minister notification', [
                'request_id' => $request->id,
                'scheduling_sheet_id' => $schedulingSheet->id ?? null,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notifications when final documents are ready
     */
    public static function onFinalDocumentsReady(Request $request)
    {
        try {
            // Notify Secretariat
            $secretariat = self::getUsersByRoles(['Secretariat']);
            if (!empty($secretariat)) {
                self::sendNotification(
                    $secretariat,
                    'documents_ready_printing',
                    $request,
                    'Documents prêts pour impression',
                    'Les documents finaux sont prêts pour impression et remise au demandeur.'
                );
            }

            // Notify Applicant
            if ($request->user) {
                self::sendNotification(
                    [$request->user],
                    'documents_ready_collection',
                    $request,
                    'Vos documents sont prêts pour retrait',
                    'Félicitations ! Vos documents d\'exonération fiscale sont prêts et disponibles pour retrait.'
                );
            }

            // Notify Coordinator
            $coordinators = self::getUsersByRoles(['Coordinator']);
            if (!empty($coordinators)) {
                self::sendNotification(
                    $coordinators,
                    'process_completed',
                    $request,
                    'Processus terminé',
                    'Le processus d\'exonération fiscale a été terminé avec succès.'
                );
            }

            // Notify Tax Authorities
            $taxAuthorities = self::getUsersByRoles(['DGI', 'DGDA', 'DGEAD', 'Financial Authorities']);
            if (!empty($taxAuthorities)) {
                self::sendNotification(
                    $taxAuthorities,
                    'process_completed',
                    $request,
                    'Processus terminé',
                    'Le processus d\'exonération fiscale a été terminé avec succès.'
                );
            }

            // Notify DTMF Team
            $dtmfTeam = self::getUsersByRoles(['DTMF Team', 'DTMF Assistant', 'DTMF Officers', 'DTMF Delegate']);
            if (!empty($dtmfTeam)) {
                self::sendNotification(
                    $dtmfTeam,
                    'process_completed',
                    $request,
                    'Processus terminé',
                    'Le processus d\'exonération fiscale a été terminé avec succès.'
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to send final documents ready notification', [
                'request_id' => $request->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get users by role names
     */
    private static function getUsersByRoles(array $roleNames): array
    {
        try {
            return User::whereHas('roles', function ($query) use ($roleNames) {
                $query->whereIn('name', $roleNames);
            })->get()->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get users by roles', [
                'roles' => $roleNames,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Public helper to broadcast a simple French email to a list of users.
     */
    public static function broadcast(
        $recipients,
        Request $request,
        string $subject,
        string $message,
        string $notificationType = 'stage_change',
        string $comment = null,
        SchedulingSheet $schedulingSheet = null
    ): void {
        if ($recipients instanceof \Illuminate\Support\Collection) {
            $recipients = $recipients->all();
        }
        if (!is_array($recipients)) {
            $recipients = [$recipients];
        }
        self::sendNotification($recipients, $notificationType, $request, $subject, $message, $comment, $schedulingSheet);
    }

    /**
     * Send notification email to recipients
     */
    private static function sendNotification(
        array $recipients,
        string $notificationType,
        Request $request,
        string $subject,
        string $message,
        string $comment = null,
        SchedulingSheet $schedulingSheet = null
    ) {
        try {
            foreach ($recipients as $recipient) {
                // Determine recipient type for template layout
                $recipientType = self::getRecipientType($recipient);

                // Handle both User objects and user arrays
                $recipientEmail = $recipient instanceof User ? $recipient->email : $recipient['email'];

                Mail::to($recipientEmail)->send(
                    new RequestNotificationMail(
                        $request,
                        $notificationType,
                        $subject,
                        $message,
                        $recipient,
                        $recipientType,
                        $comment,
                        $schedulingSheet
                    )
                );

                Log::info('Email notification sent', [
                    'notification_type' => $notificationType,
                    'request_id' => $request->id,
                    'recipient_email' => $recipientEmail,
                    'action' => 'request_info'
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send notification email', [
                'notification_type' => $notificationType,
                'request_id' => $request->id,
                'recipients_count' => count($recipients),
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Determine recipient type for template layout
     */
    private static function getRecipientType($recipient): string
    {
        // If recipient is User model (direct user objects)
        if ($recipient instanceof User) {
            if ($recipient->hasRole(['Applicant', 'Project Manager'])) {
                return 'applicant';
            }
            return 'authority';
        }

        // If recipient is array (from User model conversion to array)
        if (is_array($recipient)) {
            // For now, we assume array recipients are authorities
            // since applicants are passed as User objects directly
            return 'authority';
        }

        return 'authority';
    }
}
