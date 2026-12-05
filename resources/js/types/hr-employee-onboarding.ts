import type { QualificationFormOptions } from './qualification';

export type HREmployeeOnboardingOption = {
    id: number;
    name: string;
};

export type HREmployeeOnboardingManagerOption = HREmployeeOnboardingOption & {
    employeeCode: string;
};

export type HREmployeeOnboardingRankTypeOption = {
    value: 'academic' | 'administrative';
    name: string;
};

export type HREmployeeOnboardingFormOptions = {
    genders: HREmployeeOnboardingOption[];
    nationalities: HREmployeeOnboardingOption[];
    categories: HREmployeeOnboardingOption[];
    departments: HREmployeeOnboardingOption[];
    managers: HREmployeeOnboardingManagerOption[];
    maritalStatuses: HREmployeeOnboardingOption[];
    religions: HREmployeeOnboardingOption[];
    specialNeeds: HREmployeeOnboardingOption[];
    jobTitles: HREmployeeOnboardingOption[];
    organizations: HREmployeeOnboardingOption[];
    leavePolicies: HREmployeeOnboardingOption[];
    primaryIdentityTypes: HREmployeeOnboardingOption[];
    passportIdentityType: HREmployeeOnboardingOption;
    iqamaIdentityTypeId: number;
    iqamaEarliestExpiryDate: string;
    academicRanks: HREmployeeOnboardingOption[];
    administrativeRanks: HREmployeeOnboardingOption[];
    rankTypes: HREmployeeOnboardingRankTypeOption[];
    qualification: QualificationFormOptions;
};

export type HREmployeeOnboardingProfileFormData = {
    employee_code: string;
    first_name_ar: string;
    middle_name_ar: string;
    third_name_ar: string;
    last_name_ar: string;
    first_name_en: string;
    middle_name_en: string;
    third_name_en: string;
    last_name_en: string;
    gender_id: number | null;
    nationality_id: number | null;
    category_id: number | null;
    department_id: number | null;
    email: string;
    date_of_birth: string;
    joining_date: string;
    head_id: number | null;
    marital_status_id: number | null;
    religion_id: number | null;
    special_need_id: number | null;
    place_of_birth_id: number | null;
    phone: string;
    home_telephone_number: string;
    home_country_identity: string;
    blood_type: string;
};

export type HREmployeeOnboardingIdentityFormData = {
    type: number | null;
    identity_number: string;
    place_of_issue: string;
    issue_date: string;
    expiry_date: string;
};

export type HREmployeeOnboardingAddressFormData = {
    short_address: string;
    building_number: string;
    street: string;
    secondary_number: string;
    district: string;
    postal_code: string;
    city: string;
};

export type HREmployeeOnboardingRankFormData = {
    type: 'academic' | 'administrative' | null;
    academic_rank_id: number | null;
    administrative_rank_id: number | null;
};

export type HREmployeeOnboardingQualificationFormData = {
    major_id: number | null;
    minor_id: number | null;
    educational_sublevel_id: number | null;
    included_specialty_id: number | null;
    institution_name: string;
    college_name: string;
    scientific_degree_id: number | null;
    graduation_date: string;
    graduation_country_id: number | null;
    is_last_qualification: boolean;
    rating_id: number | null;
    gpa: string;
    gpa_type_id: number | null;
    study_type_id: number | null;
    city: string;
};

export type HREmployeeOnboardingFormData = {
    employee: HREmployeeOnboardingProfileFormData;
    identity: HREmployeeOnboardingIdentityFormData;
    passport: HREmployeeOnboardingIdentityFormData;
    job_title_id: number | null;
    organization_id: number | null;
    leave_policy_id: number | null;
    address: HREmployeeOnboardingAddressFormData;
    rank: HREmployeeOnboardingRankFormData;
    qualifications: HREmployeeOnboardingQualificationFormData[];
};

export type HREmployeeOnboardingCreatePageProps = {
    formOptions: HREmployeeOnboardingFormOptions;
};
