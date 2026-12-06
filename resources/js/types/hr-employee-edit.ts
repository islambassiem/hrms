export type HREmployeeEditOption = {
    id: number;
    name: string;
};

export type HREmployeeEditProfile = {
    headId: number | null;
    employeeCode: string;
    firstNameAr: string;
    middleNameAr: string | null;
    thirdNameAr: string | null;
    lastNameAr: string;
    firstNameEn: string;
    middleNameEn: string | null;
    thirdNameEn: string | null;
    lastNameEn: string;
    genderId: number;
    nationalityId: number;
    categoryId: number;
    departmentId: number;
    personalEmail: string;
    officialEmail: string | null;
    phone: string | null;
    dateOfBirth: string | null;
    joiningDate: string | null;
    leavingDate: string | null;
    homeTelephoneNumber: string | null;
    homeCountryIdentity: string | null;
    bloodType: string | null;
    isActive: boolean;
};

export type HREmployeeEditEmployee = {
    id: number;
    profile: HREmployeeEditProfile;
    sponsorship: {
        organizationId: number;
        startDate: string;
    } | null;
    jobTitle: {
        id: number;
        name: string | null;
        startDate: string;
    } | null;
    leavePolicy: {
        id: number;
        name: string | null;
        startDate: string;
    } | null;
    academicRank: {
        id: number;
        name: string | null;
        startDate: string;
    } | null;
    administrativeRank: {
        id: number;
        name: string | null;
        startDate: string;
    } | null;
};

export type HREmployeeEditFormOptions = {
    departments: HREmployeeEditOption[];
    genders: HREmployeeEditOption[];
    categories: HREmployeeEditOption[];
    nationalities: HREmployeeEditOption[];
    organizations: HREmployeeEditOption[];
    jobTitles: HREmployeeEditOption[];
    leavePolicies: HREmployeeEditOption[];
    academicRanks: HREmployeeEditOption[];
    administrativeRanks: HREmployeeEditOption[];
    managers: HREmployeeEditOption[];
};

export type HREmployeeEditPageProps = {
    employee: HREmployeeEditEmployee;
    formOptions: HREmployeeEditFormOptions;
};

export type HREmployeeReference = {
    id: number;
    name: string;
};

export type HREmployeeAddress = {
    id: number;
    shortAddress: string;
    buildingNumber: string | null;
    street: string | null;
    secondaryNumber: string | null;
    district: string | null;
    postalCode: string | null;
    city: string | null;
};

export type HREmployeeAddressFormData = {
    short_address: string;
    building_number: string | null;
    street: string | null;
    secondary_number: string | null;
    district: string | null;
    postal_code: string | null;
    city: string | null;
};

export type HREmployeeAddressPageProps = {
    employee: HREmployeeReference;
    address: HREmployeeAddress | null;
};

export type HREmployeeIdentity = {
    id: number;
    identityTypeId: number;
    identityTypeName: string | null;
    identityNumber: string;
    placeOfIssue: string | null;
    issueDate: string | null;
    expiryDate: string | null;
    attachments: HREmployeeIdentityAttachment[];
};

export type HREmployeeIdentityAttachment = {
    id: number;
    name: string;
    size_bytes: number;
    mime_type: string | null;
};

export type HREmployeeIdentityFormData = {
    identity_type_id?: number;
    identity_number: string;
    place_of_issue: string | null;
    issue_date: string | null;
    expiry_date: string;
};

export type HREmployeeIdentityIndexPageProps = {
    employee: HREmployeeReference;
    identities: HREmployeeIdentity[];
};

export type HREmployeeIdentityCreatePageProps = {
    employee: HREmployeeReference;
    identityTypes: HREmployeeEditOption[];
};

export type HREmployeeIdentityEditPageProps = {
    employee: HREmployeeReference;
    identity: HREmployeeIdentity;
};

export type HREmployeeEditFormData = {
    head_id: number | null;
    employee_code: string;
    first_name_ar: string;
    middle_name_ar: string | null;
    third_name_ar: string | null;
    last_name_ar: string;
    first_name_en: string;
    middle_name_en: string | null;
    third_name_en: string | null;
    last_name_en: string;
    gender_id: number;
    nationality_id: number;
    category_id: number;
    department_id: number;
    email: string;
    official_email: string;
    phone: string | null;
    date_of_birth: string;
    joining_date: string;
    leaving_date: string | null;
    home_telephone_number: string | null;
    home_country_identity: string | null;
    blood_type: string | null;
    organization_id: number | null;
    organization_start_date: string | null;
    job_title_id: number | null;
    job_title_effective_date: string | null;
    leave_policy_id: number | null;
    leave_policy_effective_date: string | null;
    rank_type: 'academic' | 'administrative' | null;
    academic_rank_id: number | null;
    administrative_rank_id: number | null;
    rank_effective_date: string | null;
};
