/**
 * shared shapes for the village information system.
 *
 * these mirror what the inertia controllers send; keeping them in one place
 * means a change to a payload surfaces as a type error rather than a blank
 * area on a page.
 */

/** status chip tone. always rendered together with an icon — never colour alone. */
export type Tone = 'draft' | 'sent' | 'review' | 'valid' | 'reject';

export type VillageIdentity = {
    village_name: string;
    district: string;
    regency: string;
    province: string;
    postal_code?: string;
    office_address: string;
    phone: string;
    email: string;
    service_hours: { day: string; hours: string }[];
    social_media?: { name: string; url: string; icon: string }[];
};

export type Role =
    | 'citizen'
    | 'rt'
    | 'publikasi'
    | 'verification'
    | 'official'
    | 'super_admin';

export type Permissions = {
    role: Role;
    roleLabel: string;
    staff: boolean;
    accountActive: boolean;
    manageResidents: boolean;
    manageContent: boolean;
    manageUsers: boolean;
    assignRt: boolean;
    verify: boolean;
    validate: boolean;
    viewAudit: boolean;
    rtLeader: boolean;
};

export type Statistic = {
    label: string;
    value: string;
    unit: string | null;
    delta: string | null;
    source: string;
    category?: string;
    updated: string;
};

export type ContentSummary = {
    slug: string;
    title: string;
    summary: string;
    image: string | null;
    category: string | null;
    date: string | null;
};

export type Content = {
    slug: string;
    title: string;
    summary: string;
    body: string;
    image: string | null;
    gallery: string[] | null;
    category: string | null;
    meta: Record<string, unknown> | null;
    published_at: string | null;
};

export type Service = {
    code: string;
    slug: string;
    name: string;
    description: string;
    estimated_days: number;
    fee: string;
    icon: string;
    requirement_count?: number;
};

export type FormField = {
    key: string;
    label: string;
    type: 'text' | 'textarea' | 'date' | 'number' | 'tel' | 'select';
    required: boolean;
    options: string[] | null;
    hint: string | null;
};

export type DocumentRequirement = {
    id: number;
    name: string;
    note: string | null;
    required: boolean;
};

export type LetterTypeForm = {
    slug: string;
    code: string;
    name: string;
    description: string;
    estimated_days: number;
    fee: string;
    fields: FormField[];
    requirements: DocumentRequirement[];
};

export type Attachment = {
    id: number;
    requirement_id?: number | null;
    requirement: string | null;
    required?: boolean;
    name: string;
    size: string;
    image: boolean;
    status: string;
    status_label: string;
    tone: Tone;
    note: string | null;
};

export type HistoryStep = {
    label: string;
    tone: Tone;
    icon: string;
    actor: string;
    note: string | null;
    time: string | null;
};

export type SubmissionSummary = {
    ticket_no: string;
    type: string;
    applicant?: string;
    status: string;
    status_label: string;
    tone: Tone;
    icon: string;
    created?: string | null;
    updated?: string | null;
};

export type SubmissionDetail = {
    ticket_no: string;
    type: string;
    type_slug: string;
    purpose: string;
    form_data: Record<string, string>;
    fields: { label: string; value: string | null }[];
    status: string;
    status_label: string;
    status_description: string;
    tone: Tone;
    icon: string;
    locked: boolean;
    /** the request has reached a state it will not move out of. */
    final: boolean;
    estimated_days: number;
    operator_note: string | null;
    rejection_reason: string | null;
    created: string | null;
    submitted: string | null;
    missing_requirements: string[];
    attachments: Attachment[];
    history?: HistoryStep[];
    document?: {
        letter_no: string;
        issued_date: string;
        valid_until: string | null;
        signer: string;
        valid: boolean;
    } | null;
};

export type StaffSubmission = {
    ticket_no: string;
    type: string;
    type_code: string;
    purpose: string;
    channel: string;
    status: string;
    status_label: string;
    tone: Tone;
    icon: string;
    estimated_days: number;
    age_days: number | null;
    overdue: boolean;
    submitted: string | null;
    operator_note: string | null;
    rejection_reason: string | null;
    applicant: {
        name: string;
        nik: string;
        resident_id: number | null;
        family_card_no: string | null;
        birth_place_date: string | null;
        occupation: string | null;
        address: string | null;
        contact: string | null;
        email: string | null;
        linked: boolean;
    };
    fields: { label: string; value: string | null }[];
    attachments: Attachment[];
    missing_requirements: string[];
    /** moves the workflow allows from the current status — see PresentsSubmission. */
    can: {
        start: boolean;
        forward: boolean;
        revision: boolean;
        reject: boolean;
    };
    history: HistoryStep[];
    document: {
        letter_no: string;
        issued_date: string;
        signer: string;
    } | null;
};

export type QueueRow = {
    ticket_no: string;
    type: string;
    applicant: string;
    status: string;
    status_label: string;
    tone: Tone;
    icon: string;
    channel: string;
    submitted: string | null;
    age_days: number | null;
    overdue: boolean;
};

/** laravel's length-aware paginator payload. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};
