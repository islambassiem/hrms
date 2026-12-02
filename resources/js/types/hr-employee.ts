export type HREmployeeDirectoryOption = {
    id: number;
    name: string;
};

export type HREmployeeDirectoryEmployee = {
    id: number;
    employeeCode: string;
    name: string;
    image: string | null;
    gender: HREmployeeDirectoryOption | null;
    department: HREmployeeDirectoryOption | null;
    officialEmail: string | null;
    iqamaNumber: string | null;
    isActive: boolean;
};

export type HREmployeeDirectoryFilters = {
    search: string | null;
    entityIds: number[];
    departmentIds: number[];
    genderIds: number[];
    categoryIds: number[];
    nationalityIds: number[];
    scientificDegreeIds: number[];
    sponsorshipIds: number[];
    isActive: boolean | null;
    employmentStartDate: string | null;
    employmentEndDate: string | null;
};

export type HREmployeeDirectoryFilterOptions = {
    entities: HREmployeeDirectoryOption[];
    departments: HREmployeeDirectoryOption[];
    genders: HREmployeeDirectoryOption[];
    categories: HREmployeeDirectoryOption[];
    nationalities: HREmployeeDirectoryOption[];
    scientificDegrees: HREmployeeDirectoryOption[];
    sponsorships: HREmployeeDirectoryOption[];
};

export type HREmployeeDirectoryPaginationLinks = {
    first: string | null;
    last: string | null;
    next: string | null;
    prev: string | null;
};

export type HREmployeeDirectoryPaginationMeta = {
    current_page: number;
    last_page: number;
    total: number;
};

export type HREmployeeDirectoryPageProps = {
    employees: {
        data: HREmployeeDirectoryEmployee[];
        links: HREmployeeDirectoryPaginationLinks;
        meta: HREmployeeDirectoryPaginationMeta;
    };
    filters: HREmployeeDirectoryFilters;
    filterOptions: HREmployeeDirectoryFilterOptions;
};
