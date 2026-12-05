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
    email: string;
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
};

export type HREmployeeEditFormOptions = {
    departments: HREmployeeEditOption[];
    genders: HREmployeeEditOption[];
    categories: HREmployeeEditOption[];
    nationalities: HREmployeeEditOption[];
    organizations: HREmployeeEditOption[];
    managers: HREmployeeEditOption[];
};

export type HREmployeeEditPageProps = {
    employee: HREmployeeEditEmployee;
    formOptions: HREmployeeEditFormOptions;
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
    phone: string | null;
    date_of_birth: string;
    joining_date: string;
    leaving_date: string | null;
    home_telephone_number: string | null;
    home_country_identity: string | null;
    blood_type: string | null;
    organization_id: number | null;
    organization_start_date: string | null;
};
