import type { LeaveRequestStatus } from './leave';

export type HRLeaveEmployeeOption = {
    id: number;
    name: string;
    employeeCode: string;
};

export type HRLeaveFilterOption = {
    id: number;
    name: string;
};

export type HRLeaveTypeOption = {
    id: number;
    label: string;
    description: string | null;
};

export type HRLeaveFilters = {
    employeeId: number | null;
    departmentId: number | null;
    genderId: number | null;
    leaveTypeId: number | null;
    status: LeaveRequestStatus | null;
    startDate: string | null;
    endDate: string | null;
};

export type HRLeaveAttachment = {
    id: number;
    name: string;
    sizeBytes: number;
    mimeType: string | null;
    downloadUrl: string;
};

export type HRLeaveWorkflowAction = {
    id: number;
    stepName: string;
    stepOrder: number;
    action: LeaveRequestStatus;
    comment: string | null;
    actorName: string | null;
};

export type HRLeaveRequest = {
    id: number;
    employee: {
        id: number;
        name: string;
        employeeCode: string;
        department: string | null;
        gender: string | null;
    } | null;
    leaveType: HRLeaveTypeOption | null;
    startDate: string;
    endDate: string;
    durationDays: number;
    status: LeaveRequestStatus;
    submittedDate: string;
    reason: string | null;
    attachments: HRLeaveAttachment[];
    workflowActions: HRLeaveWorkflowAction[];
    canDecide: boolean;
};

export type HRLeavePageLinkSet = {
    first: string | null;
    last: string | null;
    next: string | null;
    prev: string | null;
};

export type HRLeavePageMeta = {
    current_page: number;
    last_page: number;
    total: number;
};

export type HRPaginatedLeaveRequests = {
    data: HRLeaveRequest[];
    links: HRLeavePageLinkSet;
    meta: HRLeavePageMeta;
};

export type HRLeaveIndexPageProps = {
    filters: HRLeaveFilters;
    filterOptions: {
        employees: HRLeaveEmployeeOption[];
        departments: HRLeaveFilterOption[];
        genders: HRLeaveFilterOption[];
        leaveTypes: HRLeaveTypeOption[];
        statuses: LeaveRequestStatus[];
    };
    leaveRequests: HRPaginatedLeaveRequests;
};

export type HRLeaveDetailPageProps = {
    leaveRequest: HRLeaveRequest;
};
