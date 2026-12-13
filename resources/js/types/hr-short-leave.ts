import type { LeaveRequestStatus } from './leave';

export type HRShortLeaveEmployeeOption = {
    id: number;
    name: string;
    employeeCode: string;
};

export type HRShortLeaveFilterOption = {
    id: number;
    name: string;
};

export type HRShortLeaveTypeOption = {
    id: number;
    name: string;
    description: string | null;
};

export type HRShortLeaveFilters = {
    employeeId: number | null;
    departmentId: number | null;
    genderId: number | null;
    shortLeaveTypeId: number | null;
    status: LeaveRequestStatus | null;
    startDate: string | null;
    endDate: string | null;
};

export type HRShortLeaveAttachment = {
    id: number;
    name: string;
    sizeBytes: number;
    mimeType: string | null;
    downloadUrl: string;
};

export type HRShortLeaveWorkflowAction = {
    id: number;
    stepName: string;
    stepOrder: number;
    action: LeaveRequestStatus;
    comment: string | null;
    actorName: string | null;
};

export type HRShortLeaveRequest = {
    id: number;
    employee: {
        id: number;
        name: string;
        employeeCode: string;
        department: string | null;
        gender: string | null;
    } | null;
    shortLeaveType: HRShortLeaveTypeOption | null;
    shortLeaveDate: string;
    shortLeaveFrom: string;
    shortLeaveTo: string;
    status: LeaveRequestStatus;
    submittedDate: string;
    attachments: HRShortLeaveAttachment[];
    workflowActions: HRShortLeaveWorkflowAction[];
    canDecide: boolean;
};

export type HRShortLeavePageLinkSet = {
    first: string | null;
    last: string | null;
    next: string | null;
    prev: string | null;
};

export type HRShortLeavePageMeta = {
    current_page: number;
    last_page: number;
    total: number;
};

export type HRPaginatedShortLeaveRequests = {
    data: HRShortLeaveRequest[];
    links: HRShortLeavePageLinkSet;
    meta: HRShortLeavePageMeta;
};

export type HRShortLeaveIndexPageProps = {
    filters: HRShortLeaveFilters;
    filterOptions: {
        employees: HRShortLeaveEmployeeOption[];
        departments: HRShortLeaveFilterOption[];
        genders: HRShortLeaveFilterOption[];
        shortLeaveTypes: HRShortLeaveTypeOption[];
        statuses: LeaveRequestStatus[];
    };
    shortLeaveRequests: HRPaginatedShortLeaveRequests;
};

export type HRShortLeaveDetailPageProps = {
    shortLeaveRequest: HRShortLeaveRequest;
};
