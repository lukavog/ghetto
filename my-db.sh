#!/bin/bash

# Yii2 Enhanced Template - Database Setup Script

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[0;33m'
BLUE='\033[0;34m'
DIM='\033[0;90m'
BOLD='\033[1m'
NC='\033[0m'

# Symbols
CHECK="${GREEN}✓${NC}"
CROSS="${RED}✗${NC}"
ARROW="${BLUE}→${NC}"
WARN="${YELLOW}!${NC}"

# Spinner
spin() {
    local pid=$1
    local msg=$2
    local spinstr='⠋⠙⠹⠸⠼⠴⠦⠧⠇⠏'
    while kill -0 $pid 2>/dev/null; do
        for i in $(seq 0 9); do
            printf "\r  ${BLUE}${spinstr:$i:1}${NC} %s" "$msg"
            sleep 0.1
        done
    done
    printf "\r"
}

# Print functions
info() { printf "  ${ARROW} %s\n" "$1"; }
success() { printf "  ${CHECK} %s\n" "$1"; }
warn() { printf "  ${WARN} ${YELLOW}%s${NC}\n" "$1"; }
error() { printf "  ${CROSS} ${RED}%s${NC}\n" "$1"; }
dim() { printf "  ${DIM}%s${NC}\n" "$1"; }

# Header
clear
printf "\n"
printf "  ${BOLD}Yii2 Database Setup${NC}\n"
printf "  ${DIM}────────────────────${NC}\n\n"

# Validate required files
REQUIRED_FILES=(".env" "db/schema.sql" "db/schema-compact.sql" "db/test-data.sql")
MISSING_FILES=()

for file in "${REQUIRED_FILES[@]}"; do
    if [ ! -f "$file" ]; then
        MISSING_FILES+=("$file")
    fi
done

if [ ${#MISSING_FILES[@]} -ne 0 ]; then
    printf "\n"
    printf "  ${RED}┌─────────────────────────────────────┐${NC}\n"
    printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: Missing required files     ${RED}│${NC}\n"
    printf "  ${RED}└─────────────────────────────────────┘${NC}\n\n"
    for file in "${MISSING_FILES[@]}"; do
        error "$file"
    done
    if [[ " ${MISSING_FILES[@]} " =~ " .env " ]]; then
        printf "\n"
        dim "Copy .env.example to .env and configure credentials."
    fi
    printf "\n"
    exit 1
fi
success "Required files found"

# Extract database credentials from .env
DB_DSN=$(grep -E '^DB_DSN=' .env | cut -d '=' -f2)
DB_USERNAME=$(grep -E '^DB_USERNAME=' .env | cut -d '=' -f2)
DB_PASSWORD=$(grep -E '^DB_PASSWORD=' .env | cut -d '=' -f2)

if [ -n "$DB_DSN" ]; then
    DB_NAME=$(echo $DB_DSN | sed 's/.*dbname=\([^;]*\).*/\1/')
    DB_HOST=$(echo $DB_DSN | sed 's/.*host=\([^;]*\).*/\1/')
else
    DB_NAME=$(grep -E '^DB_NAME=' .env | cut -d '=' -f2)
    DB_HOST=$(grep -E '^DB_HOST=' .env | cut -d '=' -f2)
    [ -z "$DB_HOST" ] && DB_HOST="localhost"
fi

printf "\n"
dim "Host: $DB_HOST  |  Database: $DB_NAME  |  User: $DB_USERNAME"
printf "\n"

# Test MySQL connection with spinner
TEMP_ERR=$(mktemp)
(mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" -e "SELECT 1;" 2>"$TEMP_ERR" >/dev/null; echo $? > "$TEMP_ERR.status") &
spin $! "Testing connection"
wait

CONN_STATUS=$(cat "$TEMP_ERR.status" 2>/dev/null)
CONN_ERROR=$(cat "$TEMP_ERR" 2>/dev/null)
rm -f "$TEMP_ERR" "$TEMP_ERR.status"

if [ "$CONN_STATUS" -eq 0 ]; then
    success "Connected to MySQL"
else
    printf "\n"
    printf "  ${RED}┌─────────────────────────────────────────────┐${NC}\n"
    printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: Cannot connect to MySQL             ${RED}│${NC}\n"
    printf "  ${RED}└─────────────────────────────────────────────┘${NC}\n\n"
    printf "  ${DIM}Details:${NC}\n"
    echo "$CONN_ERROR" | while read line; do
        printf "  ${RED}│${NC} %s\n" "$line"
    done
    printf "\n"
    printf "  ${DIM}Possible fixes:${NC}\n"
    dim "• Check DB_USERNAME and DB_PASSWORD in .env"
    dim "• Verify MySQL is running: sudo systemctl status mysql"
    dim "• Check if host '$DB_HOST' is correct"
    printf "\n"
    exit 1
fi

# Choose schema file
printf "\n"
printf "  ${BOLD}Schema Options${NC}\n"
printf "  ${DIM}──────────────${NC}\n"
printf "  ${BOLD}1${NC}) Full schema ${DIM}(recommended)${NC}\n"
printf "  ${BOLD}2${NC}) Compact schema ${DIM}(faster)${NC}\n"
printf "\n"
read -p "  Select [1-2]: " -n 1 -r
echo

SCHEMA_FILE="db/schema.sql"
if [[ $REPLY == "2" ]]; then
    SCHEMA_FILE="db/schema-compact.sql"
fi
success "Using $SCHEMA_FILE"

# Check if database exists
DB_EXISTS=$(mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" -e "SHOW DATABASES LIKE '$DB_NAME';" 2>/dev/null | grep "$DB_NAME" > /dev/null; echo "$?")

if [ $DB_EXISTS -eq 0 ]; then
    printf "\n"
    warn "Database '$DB_NAME' already exists"
    read -p "  Drop and recreate? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        DROP_ERROR=$(mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" -e "DROP DATABASE \`$DB_NAME\`;" 2>&1)
        if [ $? -eq 0 ]; then
            success "Database dropped"
        else
            error "Failed to drop database"
            printf "  ${RED}│${NC} %s\n" "$DROP_ERROR"
            exit 1
        fi
    else
        dim "Aborted"
        printf "\n"
        exit 1
    fi
fi

# Create database
CREATE_ERROR=$(mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>&1)
if [ $? -eq 0 ]; then
    success "Database created"
else
    error "Failed to create database"
    printf "  ${RED}│${NC} %s\n" "$CREATE_ERROR"
    dim "Ensure user has CREATE DATABASE privileges"
    exit 1
fi

# Import schema with spinner
printf "\n"
TEMP_ERR=$(mktemp)
(mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_NAME" < "$SCHEMA_FILE" 2>"$TEMP_ERR"; echo $? > "$TEMP_ERR.status") &
spin $! "Importing schema"
wait

IMPORT_STATUS=$(cat "$TEMP_ERR.status" 2>/dev/null)
IMPORT_ERROR=$(cat "$TEMP_ERR" 2>/dev/null)
rm -f "$TEMP_ERR" "$TEMP_ERR.status"

if [ "$IMPORT_STATUS" -eq 0 ]; then
    success "Schema imported"
else
    printf "\n"
    printf "  ${RED}┌─────────────────────────────────────────────┐${NC}\n"
    printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: Schema import failed               ${RED}│${NC}\n"
    printf "  ${RED}└─────────────────────────────────────────────┘${NC}\n\n"
    printf "  ${DIM}Details:${NC}\n"
    echo "$IMPORT_ERROR" | while read line; do
        printf "  ${RED}│${NC} %s\n" "$line"
    done
    printf "\n"
    printf "  ${DIM}Possible fixes:${NC}\n"
    dim "• Check $SCHEMA_FILE for syntax errors"
    dim "• Ensure user has CREATE/INSERT privileges"
    dim "• Try running manually: mysql -u $DB_USERNAME -p $DB_NAME < $SCHEMA_FILE"
    printf "\n"
    exit 1
fi

# Test data prompt
printf "\n"
printf "  ${BOLD}Test Data${NC}\n"
printf "  ${DIM}─────────${NC}\n"
dim "Comments, registrations, demo content"
printf "\n"
read -p "  Import test data? (Y/n): " -n 1 -r
echo

TEST_DATA_IMPORTED=false
if [[ -z "$REPLY" ]] || [[ $REPLY =~ ^[Yy]$ ]]; then
    TEMP_ERR=$(mktemp)
    (mysql -h "$DB_HOST" -u "$DB_USERNAME" -p"$DB_PASSWORD" "$DB_NAME" < db/test-data.sql 2>"$TEMP_ERR"; echo $? > "$TEMP_ERR.status") &
    spin $! "Importing test data"
    wait

    TESTDATA_STATUS=$(cat "$TEMP_ERR.status" 2>/dev/null)
    TESTDATA_ERROR=$(cat "$TEMP_ERR" 2>/dev/null)
    rm -f "$TEMP_ERR" "$TEMP_ERR.status"

    if [ "$TESTDATA_STATUS" -eq 0 ]; then
        success "Test data imported"
        TEST_DATA_IMPORTED=true
    else
        warn "Test data import failed"
        printf "  ${DIM}Details:${NC}\n"
        echo "$TESTDATA_ERROR" | head -3 | while read line; do
            printf "  ${YELLOW}│${NC} %s\n" "$line"
        done
        dim "You can retry: mysql -u $DB_USERNAME -p $DB_NAME < db/test-data.sql"
    fi
else
    dim "Skipped"
fi

# Success banner
printf "\n\n"
printf "  ${GREEN}┌─────────────────────────────────────┐${NC}\n"
printf "  ${GREEN}│${NC}                                     ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}   ${BOLD}${GREEN}✓ Setup Complete${NC}                  ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}                                     ${GREEN}│${NC}\n"
printf "  ${GREEN}└─────────────────────────────────────┘${NC}\n"

# Summary
printf "\n"
printf "  ${BOLD}Test Credentials${NC}\n"
printf "  ${DIM}────────────────${NC}\n"
dim "superadmin / superadmin  (Full access)"
dim "admin / admin            (Management)"
dim "moderator / moderator    (Content)"
dim "user / user              (Basic)"

printf "\n"
printf "  ${YELLOW}Change passwords in production!${NC}\n"
printf "\n"
