import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import EmployeeHeader from '@/components/employee/employee-header';
import EmployeeToolbar from '@/components/employee/employee-toolbar';
import EmployeeContent from '@/components/employee/employee-content';
import { type Employee } from '@/components/employee/types';
import { Pagination } from '@/components/views';
import { type PaginationData } from '@/components/views/types';

// Types are centralized in components/employee/types

export default function EmployeeIndex({
    title,
    employees,
    filters,
}: {
    title: string;
    employees: { data: Employee[]; current_page: number; last_page: number; per_page: number; total: number };
    filters?: { search?: string; per_page?: number };
}) {
    const [search, setSearch] = useState(filters?.search || '');

    // Breadcrumbs giống folder.tsx
    const breadcrumbs: BreadcrumbItem[] = [
        { title: title, href: '/employee' },
    ];

    const handleApplySearch = () => {
        const url = new URL(window.location.href);
        if (search) {
            url.searchParams.set('search', search);
        } else {
            url.searchParams.delete('search');
        }
        url.searchParams.set('page', '1');
        router.get(url.toString(), {}, { preserveState: true, preserveScroll: true });
    };

    const pagination: PaginationData = {
        current_page: employees.current_page,
        last_page: employees.last_page,
        per_page: employees.per_page,
        total: employees.total,
        from: employees.total === 0 ? 0 : (employees.current_page - 1) * employees.per_page + 1,
        to: Math.min(employees.current_page * employees.per_page, employees.total),
    };

    const handlePageChange = (page: number) => {
        const url = new URL(window.location.href);
        url.searchParams.set('page', page.toString());
        router.get(url.toString(), {}, { preserveState: true, preserveScroll: true });
    };

    const handlePerPageChange = (perPage: number) => {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', perPage.toString());
        url.searchParams.set('page', '1');
        router.get(url.toString(), {}, { preserveState: true, preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title} />

            <div className="flex h-full flex-1 flex-col bg-background text-foreground">
                {/* Header */}
                <div className="flex items-center justify-between p-6 border-b border-border">
                    <EmployeeHeader title={title} />
                    <EmployeeToolbar
                        search={search}
                        setSearch={setSearch}
                        onSearch={handleApplySearch}
                    />
                </div>

                {/* Content */}
                <div className="flex-1 flex flex-col p-6">
                    <div className="mb-6 flex items-center justify-between">
                        <h2 className="text-lg font-semibold text-foreground">
                            Danh sách nhân viên ({employees.total})
                        </h2>
                    </div>
                    <EmployeeContent
                        employees={employees.data}
                        currentPage={employees.current_page}
                        perPage={employees.per_page}
                    />
                    <div className="mt-6">
                        <Pagination
                            pagination={pagination}
                            onPageChange={handlePageChange}
                            onPerPageChange={handlePerPageChange}
                        />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}