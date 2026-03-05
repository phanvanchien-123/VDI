import ZohoPeopleMappingController from '@/actions/App/Http/Controllers/ZohoPeopleMappingController';
import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Database, FileText, RefreshCw, FileDown, Users, Zap } from 'lucide-react';
import { toast } from 'sonner';
import FormCard from '@/components/form-card';
import PullFilesModal from '@/components/pull-files-modal';

type TabularSection = {
  id: string;
  section_name: string;
  section_label: string;
};

type Field = {
  id: string;
  field_name: string;
  field_label: string;
  field_type: string;
  field_maxlength?: number | null;
  field_maxsize?: number | null;
  field_autofillvalue?: string | null;
  ismandatory: boolean;
  tabular_section_id?: string | null;
};

type Form = {
  id: string;
  form_link_name: string;
  form_name: string;
  form_description: string;
  iscustom: boolean;
  isVisible: boolean;
  is_sync_enabled: boolean;
  folder_group_mode: 'default' | 'field';
  folder_group_field_id: string | null;
  folder_group_fields: {
    id: string;
    field_name: string;
    field_label: string;
  }[];
  tabular_sections: TabularSection[];
  fields: Field[];
  // Sync status fields
  last_sync_at: string | null;
  last_sync_records_count: number | null;
  last_sync_status: 'success' | 'failed' | 'in_progress' | null;
  employee_mapping?: {
    total: number;
    items: {
      local_field: string;
      local_field_type: string;
      zoho_field: string;
      label: string;
      is_required: boolean;
      type_label?: string;
    }[];
    zohoFields: {
      id: string;
      field_name: string;
      field_label: string;
      field_type: string;
      ismandatory: boolean;
    }[];
  } | null;
};

interface PageProps {
  forms: Form[];
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Zoho People Mappings',
    href: '/zoho-people-mapping',
  },
];

export default function ZohoPeopleMappingPage({ forms }: PageProps) {
  const { props } = usePage();
  const [isSyncingAll, setIsSyncingAll] = useState(false);
  const [isSyncingFields, setIsSyncingFields] = useState(false);
  const [syncingForms, setSyncingForms] = useState<Set<string>>(new Set());
  const [pullFilesModal, setPullFilesModal] = useState<{
    isOpen: boolean;
    formLinkName: string;
    formName: string;
  }>({
    isOpen: false,
    formLinkName: '',
    formName: '',
  });
  const [isSyncingEmployees, setIsSyncingEmployees] = useState(false);
  const [isSyncingAllFiles, setIsSyncingAllFiles] = useState(false);
  const [isSyncingAllZoho, setIsSyncingAllZoho] = useState(false);
  const [syncingFilesForms, setSyncingFilesForms] = useState<Set<string>>(new Set());

  const errors = (props as any).errors || {};

  function syncAllForms() {
    setIsSyncingAll(true);
    router.post(ZohoPeopleMappingController.syncAllForms.url(), {}, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => setIsSyncingAll(false)
    });
  }

  function syncFieldsAndSections() {
    setIsSyncingFields(true);
    router.post(ZohoPeopleMappingController.syncFieldsAndSections.url(), {}, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => setIsSyncingFields(false)
    });
  }

  function syncSingleFormFieldsAndSections(formId: string) {
    setSyncingForms(prev => new Set(prev).add(formId));
    router.post(ZohoPeopleMappingController.syncSingleFormFieldsAndSections.url(formId), {}, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => setSyncingForms(prev => {
        const newSet = new Set(prev);
        newSet.delete(formId);
        return newSet;
      })
    });
  }

  function openPullFilesModal(formLinkName: string, formName: string) {
    setPullFilesModal({
      isOpen: true,
      formLinkName,
      formName,
    });
  }

  function closePullFilesModal() {
    setPullFilesModal({
      isOpen: false,
      formLinkName: '',
      formName: '',
    });
  }

  function syncEmployees() {
    setIsSyncingEmployees(true);
    router.post(ZohoPeopleMappingController.syncEmployees.url(), {}, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => setIsSyncingEmployees(false)
    });
  }

  function syncFilesByForm(formLinkName: string) {
    setSyncingFilesForms(prev => new Set(prev).add(formLinkName));
    router.post(ZohoPeopleMappingController.syncFileByForm.url(), { form_link_name: formLinkName }, {
      preserveScroll: true,
      onSuccess: (res) => {
        const flash = (res.props as any).flash;
        if (flash?.status === 'success') {
          toast.success(flash.message);
        }
        if (flash?.status === 'error') {
          toast.error(flash.errorMessage);
        }
      },
      onFinish: () => setSyncingFilesForms(prev => {
        const newSet = new Set(prev);
        newSet.delete(formLinkName);
        return newSet;
      })
    });
  }

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Zoho People Mappings" />

      <div className="flex h-full flex-1 flex-col bg-background text-foreground">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-border">
          <div className="flex items-center gap-4">

          </div>

          <div className="flex items-center gap-3">
            <Button
              onClick={syncAllForms}
              disabled={isSyncingAll}
              variant="outline"
              className="flex items-center gap-2"
            >
              <Database className="h-4 w-4" />
              {isSyncingAll ? 'Đang đồng bộ...' : 'Đồng bộ form'}
            </Button>

            <Button
              onClick={syncFieldsAndSections}
              disabled={isSyncingFields}
              variant="outline"
              className="flex items-center gap-2"
            >
              <RefreshCw className="h-4 w-4" />
              {isSyncingFields ? 'Đang đồng bộ...' : 'Đồng bộ field & section'}
            </Button>
          </div>
        </div>

        {/* Content */}
        <div className="flex-1 p-6">
          {/* Stats */}
          <div className="flex items-center gap-4 mb-6">
            <div className="flex items-center gap-2">
              <FileText className="h-5 w-5 text-muted-foreground" />
              <span className="text-sm font-medium">
                {forms.length} Forms
              </span>
            </div>
            <div className="flex items-center gap-2">
              <Badge variant="outline" className="text-xs">
                {forms.reduce((acc, form) => acc + form.tabular_sections.length, 0)} Sections
              </Badge>
              <Badge variant="outline" className="text-xs">
                {forms.reduce((acc, form) => acc + form.fields.length, 0)} Fields
              </Badge>
            </div>
          </div>

          {/* Forms List */}
          <div className="space-y-4">
            {forms.length === 0 ? (
              <Card>
                <CardContent className="flex flex-col items-center justify-center py-12">
                  <FileText className="h-12 w-12 text-muted-foreground mb-4" />
                  <h3 className="text-lg font-medium mb-2">Chưa có form nào</h3>
                  <p className="text-muted-foreground text-center mb-4">
                    Hãy thực hiện đồng bộ để tải về các form từ Zoho People
                  </p>
                  <Button onClick={syncAllForms} disabled={isSyncingAll}>
                    <Database className="h-4 w-4 mr-2" />
                    Đồng bộ ngay
                  </Button>
                </CardContent>
              </Card>
            ) : (
              <div className="space-y-3">
                {forms.map((form) => (
                  <FormCard
                    key={form.id}
                    form={form}
                    isSyncing={syncingForms.has(form.id)}
                    isSyncingFiles={syncingFilesForms.has(form.form_link_name)}
                    onSync={syncSingleFormFieldsAndSections}
                    onSyncFiles={syncFilesByForm}
                    onPullFiles={openPullFilesModal}
                    onSyncEmployees={syncEmployees}
                  />
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Pull Files Modal */}
      <PullFilesModal
        isOpen={pullFilesModal.isOpen}
        onClose={closePullFilesModal}
        formLinkName={pullFilesModal.formLinkName}
        formName={pullFilesModal.formName}
      />
    </AppLayout>
  );
}
