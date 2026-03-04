# Reusable View Components

This directory contains reusable view components that can be used across different pages for consistent grid/list layouts with pagination.

## Components

### Core Components
- **`ContentView`** - Main wrapper component that handles grid/list switching and pagination
- **`GridView`** - Reusable grid layout component
- **`ListView`** - Reusable list layout component  
- **`Pagination`** - Full-featured pagination with page navigation and size selection
- **`EmptyState`** - Configurable empty state component

## Usage Examples

### Basic ContentView Usage

```tsx
import { ContentView, PaginationData } from '@/components/views';

const MyPage = ({ items, pagination }: { items: MyItem[], pagination: PaginationData }) => {
    const renderGridItem = (item: MyItem, index: number) => (
        <MyItemCard key={item.id} item={item} />
    );

    const renderListItem = (item: MyItem, index: number) => (
        <MyItemRow key={item.id} item={item} />
    );

    return (
        <ContentView
            items={items}
            currentView={currentView}
            onItemClick={handleItemClick}
            pagination={pagination}
            onPageChange={handlePageChange}
            renderGridItem={renderGridItem}
            renderListItem={renderListItem}
        />
    );
};
```

### Individual Components

```tsx
// Grid View
<GridView
    items={items}
    renderItem={(item) => <ItemCard item={item} />}
    itemsPerRow={{ sm: 2, md: 3, lg: 4 }}
/>

// List View
<ListView
    items={items}
    renderItem={(item) => <ItemRow item={item} />}
/>

// Pagination
<Pagination
    pagination={paginationData}
    onPageChange={handlePageChange}
    showInfo={true}
/>

// Empty State
<EmptyState
    hasSearchQuery={!!searchQuery}
    title="No items found"
    description="Try adjusting your search terms"
    action={<Button>Create New</Button>}
/>
```

## Features

### ContentView
- **Unified Interface**: Single component handles both grid and list views
- **Pagination Support**: Built-in pagination with customizable controls
- **Empty State**: Automatic empty state handling
- **Flexible Rendering**: Custom render functions for grid and list items
- **Type Safety**: Full TypeScript generics support

### GridView
- **Responsive**: Configurable columns per breakpoint
- **Flexible**: Custom render functions for any item type
- **CSS Grid**: Modern CSS Grid layout with gap support

### ListView
- **Simple**: Clean list layout with spacing
- **Consistent**: Uniform spacing between items
- **Flexible**: Custom render functions

### Pagination
- **Complete**: First, previous, page numbers, next, last navigation
- **Smart Ellipsis**: Shows ellipsis for large page ranges
- **Page Size**: Configurable items per page
- **Info Display**: Shows current range and total items
- **Responsive**: Adapts to mobile layouts

### EmptyState
- **Configurable**: Custom title, description, icon, and action
- **Search Aware**: Different messages for search vs no data
- **Actionable**: Optional action button/component

## Type Safety

All components use TypeScript generics to ensure type safety:

```tsx
interface MyItem extends ViewItem {
    id: number;
    name: string;
    customField: string;
}

// Full type safety throughout
<ContentView<MyItem>
    items={myItems}
    renderGridItem={(item: MyItem) => ...}
    renderListItem={(item: MyItem) => ...}
/>
```

## Integration

### Folder Page Integration
- Uses `ContentView` with combined folders and files
- Custom render functions for `FolderItem` component
- Maintains existing folder/file click handlers

### Tags Page Integration  
- Uses `ContentView` with tags array
- Custom render functions for `TagItem` component
- Maintains existing tag click handlers

## Benefits

- **DRY Principle**: No code duplication between pages
- **Consistency**: Uniform pagination and layout behavior
- **Maintainability**: Single place to update view logic
- **Extensibility**: Easy to add new view types or features
- **Performance**: Optimized rendering with proper keys
- **Accessibility**: Built-in ARIA support in pagination
