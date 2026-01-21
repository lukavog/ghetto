#!/bin/bash

# FTP Deployment Script
# Usage: ./my-ftp.sh

# Configuration
FTP_PROTOCOL="sftp"
FTP_HOST="${FTP_HOST:-example.com}"
FTP_PORT="${FTP_PORT:-22}"
FTP_USER="${FTP_USER:-}"
FTP_PASS="${FTP_PASS:-}"
REMOTE_DIR="${FTP_REMOTE_DIR:-/var/www/html}"
LOCAL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Files to deploy
INCLUDE_ITEMS=(
    "assets" "commands" "components" "config" "controllers"
    "helpers" "jobs" "mail" "messages" "migrations" "models"
    "modules" "views" "web" "widgets"
    "composer.json" "composer.lock" "yii" "yii.bat" "requirements.php"
)

# Exclusions
EXCLUDE_PATTERNS=(
    ".git" ".gitignore" ".gitattributes" "vendor" "node_modules"
    "runtime" "web/assets" ".env" ".env.*" "*.local"
    ".idea" ".vscode" "*.swp" "*.swo" ".DS_Store" "Thumbs.db"
    "*.log" "*.sql" "tests" "codeception.yml"
    "my-ftp.sh" "my-clean.sh" "my-project.sh" "my-db.sh"
    "db/" "spec/" ".claude/"
)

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

# Print functions
success() { printf "  ${CHECK} %s\n" "$1"; }
error() { printf "  ${CROSS} ${RED}%s${NC}\n" "$1"; }
warn() { printf "  ${WARN} ${YELLOW}%s${NC}\n" "$1"; }
info() { printf "  ${ARROW} %s\n" "$1"; }
dim() { printf "  ${DIM}%s${NC}\n" "$1"; }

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

# Progress bar
progress_bar() {
    local current=$1
    local total=$2
    local label=$3
    local width=30

    if [ "$total" -eq 0 ]; then return; fi

    local percent=$((current * 100 / total))
    local filled=$((current * width / total))
    local empty=$((width - filled))

    # Truncate label
    if [ ${#label} -gt 30 ]; then
        label="...${label: -27}"
    fi

    printf "\r  ${BLUE}["
    printf "%${filled}s" | tr ' ' '█'
    printf "%${empty}s" | tr ' ' '░'
    printf "]${NC} %3d%% ${DIM}%s${NC}\033[K" "$percent" "$label"
}

# Load .env
load_env() {
    local env_file="$LOCAL_DIR/.env"
    if [ -f "$env_file" ]; then
        while IFS='=' read -r key value; do
            [[ "$key" =~ ^#.*$ ]] && continue
            [[ -z "$key" ]] && continue
            value="${value%\"}"
            value="${value#\"}"
            value="${value%\'}"
            value="${value#\'}"
            case "$key" in
                FTP_HOST|FTP_PORT|FTP_USER|FTP_PASS|FTP_REMOTE_DIR)
                    export "$key=$value"
                    ;;
            esac
        done < "$env_file"
        FTP_HOST="${FTP_HOST:-example.com}"
        FTP_PORT="${FTP_PORT:-22}"
        FTP_USER="${FTP_USER:-}"
        FTP_PASS="${FTP_PASS:-}"
        REMOTE_DIR="${FTP_REMOTE_DIR:-/var/www/html}"
    fi
}

# Check requirements
check_requirements() {
    if command -v lftp &> /dev/null; then
        FTP_TOOL="lftp"
        success "lftp found"
    elif command -v sftp &> /dev/null && [ "$FTP_PROTOCOL" = "sftp" ]; then
        FTP_TOOL="sftp"
        success "sftp found"
    else
        printf "\n"
        printf "  ${RED}┌─────────────────────────────────────────┐${NC}\n"
        printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: No FTP client found           ${RED}│${NC}\n"
        printf "  ${RED}└─────────────────────────────────────────┘${NC}\n\n"
        printf "  ${DIM}Install lftp:${NC}\n"
        dim "  Ubuntu: sudo apt install lftp"
        dim "  macOS: brew install lftp"
        printf "\n"
        exit 1
    fi
}

# Validate config
validate_config() {
    local errors=0

    if [ "$FTP_HOST" = "example.com" ] || [ -z "$FTP_HOST" ]; then
        error "FTP_HOST not configured"
        ((errors++))
    else
        success "Host: $FTP_HOST"
    fi

    if [ -z "$FTP_USER" ]; then
        error "FTP_USER not configured"
        ((errors++))
    else
        success "User: $FTP_USER"
    fi

    if [ -z "$FTP_PASS" ]; then
        warn "Password not set"
        read -sp "  Enter password: " FTP_PASS
        echo
        if [ -z "$FTP_PASS" ]; then
            error "Password required"
            ((errors++))
        fi
    else
        success "Password: ****"
    fi

    if [ $errors -gt 0 ]; then
        printf "\n"
        printf "  ${RED}┌─────────────────────────────────────────┐${NC}\n"
        printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: Configuration incomplete       ${RED}│${NC}\n"
        printf "  ${RED}└─────────────────────────────────────────┘${NC}\n\n"
        printf "  ${DIM}Set in .env or export:${NC}\n"
        dim "  export FTP_HOST=your-server.com"
        dim "  export FTP_USER=username"
        dim "  export FTP_PASS=password"
        printf "\n"
        exit 1
    fi

    success "Remote: $REMOTE_DIR"
    success "Protocol: $FTP_PROTOCOL (port $FTP_PORT)"
}

# Build file list
build_file_list() {
    TRANSFER_LIST=$(mktemp)
    TRANSFER_COUNT=0

    local exclude_args=()
    for pattern in "${EXCLUDE_PATTERNS[@]}"; do
        exclude_args+=(-name "$pattern" -prune -o)
    done

    for item in "${INCLUDE_ITEMS[@]}"; do
        local full_path="$LOCAL_DIR/$item"
        if [ -e "$full_path" ]; then
            if [ -d "$full_path" ]; then
                find "$full_path" "${exclude_args[@]}" -type f -print 2>/dev/null >> "$TRANSFER_LIST"
            else
                echo "$full_path" >> "$TRANSFER_LIST"
            fi
        fi
    done

    TRANSFER_COUNT=$(wc -l < "$TRANSFER_LIST" | tr -d ' ')
    TOTAL_SIZE=$(du -ch $(cat "$TRANSFER_LIST" 2>/dev/null) 2>/dev/null | tail -1 | cut -f1)
}

# Transfer files
do_transfer() {
    local start_time=$SECONDS
    local current=0

    if [ "$FTP_TOOL" = "lftp" ]; then
        local lftp_script=$(mktemp)

        case "$FTP_PROTOCOL" in
            sftp) connect_cmd="open -u $FTP_USER,$FTP_PASS sftp://$FTP_HOST:$FTP_PORT" ;;
            ftps) connect_cmd="open -u $FTP_USER,$FTP_PASS ftps://$FTP_HOST:$FTP_PORT" ;;
            ftp)  connect_cmd="open -u $FTP_USER,$FTP_PASS ftp://$FTP_HOST:$FTP_PORT" ;;
        esac

        cat > "$lftp_script" << LFTP_EOF
set ssl:verify-certificate no
set sftp:auto-confirm yes
set net:timeout 30
set net:max-retries 3
$connect_cmd
LFTP_EOF

        for item in "${INCLUDE_ITEMS[@]}"; do
            local full_path="$LOCAL_DIR/$item"
            local remote_path="$REMOTE_DIR/$item"

            if [ -e "$full_path" ]; then
                if [ -d "$full_path" ]; then
                    local exclude_opts=""
                    for pattern in "${EXCLUDE_PATTERNS[@]}"; do
                        exclude_opts="$exclude_opts --exclude $pattern"
                    done
                    echo "mirror -R --verbose=1 --parallel=4 $exclude_opts \"$full_path\" \"$(dirname $remote_path)/\"" >> "$lftp_script"
                else
                    echo "put \"$full_path\" -o \"$remote_path\"" >> "$lftp_script"
                fi
            fi
        done

        echo "quit" >> "$lftp_script"

        # Execute with progress
        TEMP_ERR=$(mktemp)
        lftp -f "$lftp_script" 2>"$TEMP_ERR" | while IFS= read -r line; do
            if [[ "$line" =~ Transferring|mirror|Uploading|to\ \` ]]; then
                local filename=$(echo "$line" | sed -n 's/.*`\([^`]*\)`.*/\1/p' | xargs basename 2>/dev/null)
                if [ -z "$filename" ]; then
                    filename=$(echo "$line" | awk '{print $NF}' | xargs basename 2>/dev/null)
                fi
                ((current++))
                if [ -n "$filename" ]; then
                    progress_bar "$current" "$TRANSFER_COUNT" "$filename"
                fi
            fi
        done

        local exit_code=${PIPESTATUS[0]}
        LFTP_ERROR=$(cat "$TEMP_ERR" 2>/dev/null)
        rm -f "$lftp_script" "$TEMP_ERR"

        if [ $exit_code -ne 0 ]; then
            printf "\n\n"
            printf "  ${RED}┌─────────────────────────────────────────┐${NC}\n"
            printf "  ${RED}│${NC}  ${BOLD}${RED}ERROR${NC}: Transfer failed                ${RED}│${NC}\n"
            printf "  ${RED}└─────────────────────────────────────────┘${NC}\n\n"
            if [ -n "$LFTP_ERROR" ]; then
                printf "  ${DIM}Details:${NC}\n"
                echo "$LFTP_ERROR" | head -5 | while read line; do
                    printf "  ${RED}│${NC} %s\n" "$line"
                done
            fi
            printf "\n"
            printf "  ${DIM}Possible fixes:${NC}\n"
            dim "• Check credentials in .env"
            dim "• Verify server is reachable: ping $FTP_HOST"
            dim "• Check firewall allows port $FTP_PORT"
            printf "\n"
            return 1
        fi
    else
        warn "Using basic $FTP_TOOL - limited progress"
        while IFS= read -r file; do
            ((current++))
            local relative_path="${file#$LOCAL_DIR/}"
            progress_bar "$current" "$TRANSFER_COUNT" "$relative_path"
        done < "$TRANSFER_LIST"
        warn "Basic mode requires sshpass for automation"
    fi

    local duration=$((SECONDS - start_time))
    local duration_str="${duration}s"
    if [ $duration -ge 60 ]; then
        duration_str="$((duration / 60))m $((duration % 60))s"
    fi

    printf "\n"
    DEPLOY_DURATION="$duration_str"
}

# Cleanup
cleanup() {
    [ -f "$TRANSFER_LIST" ] && rm -f "$TRANSFER_LIST"
}

trap cleanup EXIT
trap 'printf "\n"; warn "Cancelled"; cleanup; exit 130' INT TERM

# ============================================================================
# MAIN
# ============================================================================

clear
printf "\n"
printf "  ${BOLD}FTP Deployment${NC}\n"
printf "  ${DIM}──────────────${NC}\n\n"

dim "Source: $LOCAL_DIR"
dim "Protocol: $FTP_PROTOCOL"

# Steps
printf "\n"
printf "  ${BOLD}Requirements${NC}\n"
printf "  ${DIM}────────────${NC}\n"
check_requirements

load_env

printf "\n"
printf "  ${BOLD}Configuration${NC}\n"
printf "  ${DIM}─────────────${NC}\n"
validate_config

printf "\n"
printf "  ${BOLD}Scanning${NC}\n"
printf "  ${DIM}────────${NC}\n"

TEMP_ERR=$(mktemp)
(build_file_list 2>"$TEMP_ERR") &
spin $! "Scanning files"
wait

SCAN_ERROR=$(cat "$TEMP_ERR" 2>/dev/null)
rm -f "$TEMP_ERR"

if [ -n "$SCAN_ERROR" ]; then
    error "Scan failed"
    printf "  ${RED}│${NC} %s\n" "$SCAN_ERROR"
else
    success "$TRANSFER_COUNT files (${TOTAL_SIZE:-unknown})"
fi

# Confirm
printf "\n"
warn "Ready to deploy $TRANSFER_COUNT files to $FTP_HOST"
printf "\n"
read -p "  Press ENTER to continue or Ctrl+C to cancel..."

# Deploy
printf "\n"
printf "  ${BOLD}Deploying${NC}\n"
printf "  ${DIM}─────────${NC}\n\n"

do_transfer

# Success
printf "\n"
printf "  ${GREEN}┌─────────────────────────────────────┐${NC}\n"
printf "  ${GREEN}│${NC}                                     ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}   ${BOLD}${GREEN}✓ Deployment Complete${NC}            ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}                                     ${GREEN}│${NC}\n"
printf "  ${GREEN}└─────────────────────────────────────┘${NC}\n"

printf "\n"
dim "Files: $TRANSFER_COUNT"
dim "Size: ${TOTAL_SIZE:-N/A}"
dim "Duration: ${DEPLOY_DURATION:-N/A}"
dim "Server: $FTP_HOST"
printf "\n"
