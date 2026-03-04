# Folder Components

This directory contains all components specific to the folder page functionality. The components are organized to promote reusability and clean separation of concerns.

## Components

### Core Components
- **`FolderHeader`** - Displays folder navigation with back button
- **`FolderToolbar`** - Contains search, filters, and view controls
- **`FolderContent`** - Renders folder/file grid and list views
- **`FolderItem`** - Individual folder/file item component
- **`EmptyState`** - Shows empty state when no content is found

### Specialized Components
- **`MetadataFilter`** - Complex metadata filtering dropdown with advanced options

### Utilities
- **`useFolderNavigation`** - Custom hook for folder navigation and state management
- **`types.ts`** - Shared TypeScript interfaces and types
- **`index.ts`** - Barrel export for all components

## Usage

```tsx
import { 
    FolderHeader,
    FolderToolbar, 
    MetadataFilter,
    FolderContent,
    useFolderNavigation 
} from '@/components/folder';
```

## Architecture

The components follow these principles:
- **Separation of Concerns**: Each component has a single responsibility
- **Reusability**: Components are designed to be reusable across different contexts
- **Type Safety**: Full TypeScript support with comprehensive type definitions
- **Clean Interfaces**: Well-defined props interfaces for each component

## State Management

The `useFolderNavigation` hook centralizes:
- Folder/file navigation logic
- Search and filter operations
- URL parameter management
- Tag assignment operations
