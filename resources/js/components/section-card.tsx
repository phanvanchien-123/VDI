import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Edit2, FolderOpen } from 'lucide-react';
import SectionEditSidebar from './section-edit-sidebar';

interface SectionCardProps {
  section: {
    id: string;
    section_name: string;
    section_label: string;
  };
}

export default function SectionCard({ section }: SectionCardProps) {
  const [isHovered, setIsHovered] = useState(false);
  const [isEditSidebarOpen, setIsEditSidebarOpen] = useState(false);

  return (
    <>
      <div
        className="group relative flex items-center justify-between p-3 sm:p-4 border rounded-lg bg-card hover:bg-muted/50 transition-colors cursor-pointer"
        onMouseEnter={() => setIsHovered(true)}
        onMouseLeave={() => setIsHovered(false)}
        onClick={() => setIsEditSidebarOpen(true)}
      >
        <div className="flex items-center gap-2 sm:gap-3 flex-1 min-w-0">
          <FolderOpen className="h-4 w-4 text-muted-foreground flex-shrink-0" />
          <div className="flex-1 min-w-0">
            <div className="flex items-center gap-1 sm:gap-2 mb-1">
              <h4 className="font-medium text-sm truncate">{section.section_name}</h4>
              <Badge variant="outline" className="text-xs flex-shrink-0 hidden sm:inline-flex">
                {section.section_label}
              </Badge>
            </div>
            <p className="text-xs text-muted-foreground truncate">
              ID: {section.id}
            </p>
          </div>
        </div>
        
        {/* Edit button - only show on hover */}
        <div className={`transition-opacity duration-200 ${isHovered ? 'opacity-100' : 'opacity-0'}`}>
          <Button
            size="sm"
            variant="ghost"
            className="h-7 w-7 sm:h-8 sm:w-8 p-0 hover:bg-accent"
            onClick={(e) => {
              e.stopPropagation();
              setIsEditSidebarOpen(true);
            }}
          >
            <Edit2 className="h-3 w-3" />
            <span className="sr-only">Edit section</span>
          </Button>
        </div>
      </div>

      <SectionEditSidebar
        isOpen={isEditSidebarOpen}
        onClose={() => setIsEditSidebarOpen(false)}
        section={section}
      />
    </>
  );
}
