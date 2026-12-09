# Tables

Database: `pos`

This file is rewritten from the database after each migration.

## areas

- id
- restaurant_id
- name
- display_order
- is_active
- created_at
- updated_at
- deleted_at

## list_items

- id
- list
- name
- display_order
- is_active
- created_at
- updated_at

## locations

- id
- area_id
- location_type_id
- name
- seats
- display_order
- is_active
- created_at
- updated_at
- deleted_at

## restaurants

- id
- created_by_id
- name
- address
- city
- state
- zip
- logo_path
- website_url
- status
- approved_at
- created_at
- updated_at

## users

- id
- first_name
- last_name
- date_of_birth
- state
- email
- email_verified_at
- password
- remember_token
- system_admin
- created_at
- updated_at
