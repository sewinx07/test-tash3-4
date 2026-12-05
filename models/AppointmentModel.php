<?php
declare(strict_types=1);

/**
 * MODULE 4 — Entité Appointment (table `appointments`).
 * Modèle purement orienté données : AUCUNE requête SQL n'est présente ici.
 * Les propriétés professionalName et patientName proviennent de jointures SQL
 * (alias `professional_name` et `patient_name`) et servent uniquement à l'affichage.
 */
final class AppointmentModel
{
    private ?int $id = null;
    private int $patientId = 0;
    private int $professionalId = 0;
    private ?int $slotId = null;
    private string $appointmentDate = '';
    private string $reason = '';
    private string $status = 'pending';
    private ?string $followUpNotes = null;
    private ?string $createdAt = null;
    private string $professionalName = '';
    private string $patientName = '';
    private ?int $slotDuration = null;

    public function __construct()
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getPatientId(): int
    {
        return $this->patientId;
    }

    public function setPatientId(int $patientId): void
    {
        $this->patientId = $patientId;
    }

    public function getProfessionalId(): int
    {
        return $this->professionalId;
    }

    public function setProfessionalId(int $professionalId): void
    {
        $this->professionalId = $professionalId;
    }

    public function getSlotId(): ?int
    {
        return $this->slotId;
    }

    public function setSlotId(?int $slotId): void
    {
        $this->slotId = $slotId;
    }

    public function getAppointmentDate(): string
    {
        return $this->appointmentDate;
    }

    public function setAppointmentDate(string $appointmentDate): void
    {
        $this->appointmentDate = $appointmentDate;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function setReason(string $reason): void
    {
        $this->reason = $reason;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getFollowUpNotes(): ?string
    {
        return $this->followUpNotes;
    }

    public function setFollowUpNotes(?string $followUpNotes): void
    {
        $this->followUpNotes = $followUpNotes;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getProfessionalName(): string
    {
        return $this->professionalName;
    }

    public function setProfessionalName(string $professionalName): void
    {
        $this->professionalName = $professionalName;
    }

    public function getPatientName(): string
    {
        return $this->patientName;
    }

    public function setPatientName(string $patientName): void
    {
        $this->patientName = $patientName;
    }

    public function getSlotDuration(): ?int
    {
        return $this->slotDuration;
    }

    /** Construit l'entité à partir d'une ligne PDO (FETCH_ASSOC). */
    public static function fromArray(array $row): self
    {
        $model = new self();
        $model->id = isset($row['id']) ? (int)$row['id'] : null;
        $model->patientId = (int)($row['patient_id'] ?? 0);
        $model->professionalId = (int)($row['professional_id'] ?? 0);
        $model->slotId = isset($row['slot_id']) && $row['slot_id'] !== null ? (int)$row['slot_id'] : null;
        $model->appointmentDate = (string)($row['appointment_date'] ?? '');
        $model->reason = (string)($row['reason'] ?? '');
        $model->status = (string)($row['status'] ?? 'pending');
        $model->followUpNotes = isset($row['follow_up_notes']) && $row['follow_up_notes'] !== null
            ? (string)$row['follow_up_notes']
            : null;
        $model->createdAt = isset($row['created_at']) ? (string)$row['created_at'] : null;
        $model->professionalName = (string)($row['professional_name'] ?? '');
        $model->patientName = (string)($row['patient_name'] ?? '');
        $model->slotDuration = isset($row['slot_duration']) && $row['slot_duration'] !== null ? (int)$row['slot_duration'] : null;
        return $model;
    }
}
