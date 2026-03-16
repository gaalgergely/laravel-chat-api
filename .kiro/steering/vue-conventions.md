---
inclusion: fileMatch
fileMatchPattern: "frontend/**"
---

# Vue.js Frontend Conventions

## General
- Use Vue 3 with Composition API (`<script setup>` syntax)
- Use TypeScript for all `.vue` and `.ts` files
- Use Vite as the build tool

## State Management
- Use Pinia for global state (auth, users, friends, messages)
- Keep stores focused — one store per domain concern
- Use `defineStore` with setup function syntax

## Routing
- Use Vue Router 4 with typed route definitions
- Implement navigation guards for auth and email verification checks
- Use lazy-loaded route components for code splitting

## HTTP Client
- Use Axios with a centralized instance configured with base URL and auth headers
- Create an Axios interceptor for 401 responses to clear auth state and redirect to login
- Handle errors consistently — display user-friendly messages

## Components
- Use single-file components (`.vue`) with `<script setup lang="ts">`
- Keep components small and focused on a single responsibility
- Use props and emits for parent-child communication
- Use composables for reusable logic

## Naming
- Components: PascalCase (e.g., `FriendList.vue`, `MessageInput.vue`)
- Composables: camelCase with `use` prefix (e.g., `useAuth.ts`, `useFriends.ts`)
- Stores: camelCase with `use` prefix and `Store` suffix (e.g., `useAuthStore.ts`)
- Views/Pages: PascalCase with `View` suffix (e.g., `LoginView.vue`, `MessagesView.vue`)

## Styling
- Use Tailwind CSS utility classes for all styling
- Prefer Tailwind utilities over scoped CSS — only use scoped styles for edge cases Tailwind can't handle
- Mobile-first responsive design using Tailwind breakpoints (sm, md, lg, xl)
- Use Tailwind's `@apply` sparingly — prefer inline utility classes

## Error Handling
- Display field-level validation errors from API responses
- Show toast/notification for network errors and 500 responses
- Use error boundaries or fallback UI for unhandled component errors
