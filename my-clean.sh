#!/bin/bash

# Project Cleanup Script
# Usage: ./my-clean.sh [--dry-run] [--no-gitkeep] [--force] [--sudo]

set -e
set -o pipefail
export LC_NUMERIC=C

# Trap errors and ensure clean terminal state
cleanup_on_error() {
    printf "\n  \033[0;31m✗ Script failed unexpectedly\033[0m\n\n"
    exit 1
}
trap cleanup_on_error ERR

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

# Script directory
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"

# Directories to clean
declare -A CLEAN_DIRS=(
    ["uploads"]="$SCRIPT_DIR/web/uploads"
    ["assets"]="$SCRIPT_DIR/web/assets"
    ["runtime"]="$SCRIPT_DIR/runtime"
)

# Parse arguments
DRY_RUN=false
KEEP_GITKEEP=true
FORCE=false
USE_SUDO=false
SUDO_CMD=""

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
    local width=30

    # Safety check to prevent division by zero
    if [ "$total" -eq 0 ]; then
        return 0
    fi

    local percent=$((current * 100 / total))
    local filled=$((current * width / total))

    # Ensure filled doesn't exceed width
    if [ "$filled" -gt "$width" ]; then
        filled=$width
    fi

    local empty=$((width - filled))

    printf "\r  ${BLUE}["
    printf "%${filled}s" | tr ' ' '█'
    printf "%${empty}s" | tr ' ' '░'
    printf "]${NC} %3d%% " "$percent"
}

for arg in "$@"; do
    case $arg in
        --dry-run)
            DRY_RUN=true
            ;;
        --no-gitkeep)
            KEEP_GITKEEP=false
            ;;
        --force)
            FORCE=true
            ;;
        --sudo)
            USE_SUDO=true
            SUDO_CMD="sudo"
            ;;
        --help)
            clear
            printf "\n"
            printf "  ${BOLD}Project Cleanup${NC}\n"
            printf "  ${DIM}───────────────${NC}\n\n"
            printf "  ${BOLD}Usage:${NC} $0 [OPTIONS]\n\n"
            printf "  ${BOLD}Options:${NC}\n"
            dim "  --dry-run     Show what would be deleted"
            dim "  --no-gitkeep  Also delete .gitkeep files"
            dim "  --force       Skip confirmation"
            dim "  --sudo        Use sudo for www-data files"
            printf "\n"
            printf "  ${BOLD}Directories:${NC}\n"
            dim "  web/uploads/  User uploads"
            dim "  web/assets/   Compiled assets"
            dim "  runtime/      Logs and cache"
            printf "\n"
            exit 0
            ;;
        *)
            error "Unknown option: $arg"
            dim "Use --help for usage"
            exit 1
            ;;
    esac
done

# Count files
count_files() {
    local dir=$1
    if [ ! -d "$dir" ]; then
        echo "0"
        return
    fi
    if [ "$KEEP_GITKEEP" = true ]; then
        $SUDO_CMD find "$dir" -type f ! -name '.gitkeep' ! -name '.gitignore' 2>/dev/null | wc -l
    else
        $SUDO_CMD find "$dir" -type f ! -name '.gitignore' 2>/dev/null | wc -l
    fi
}

# Get size in bytes
get_size_bytes() {
    local dir=$1
    if [ ! -d "$dir" ]; then
        echo "0"
        return
    fi
    if [ "$KEEP_GITKEEP" = true ]; then
        $SUDO_CMD find "$dir" -type f ! -name '.gitkeep' ! -name '.gitignore' -exec du -b {} + 2>/dev/null | awk '{sum+=$1} END {print sum+0}'
    else
        $SUDO_CMD find "$dir" -type f ! -name '.gitignore' -exec du -b {} + 2>/dev/null | awk '{sum+=$1} END {print sum+0}'
    fi
}

# Format bytes
format_size() {
    local size=$1
    if [ -z "$size" ] || [ "$size" -eq 0 ]; then
        echo "0 B"
    elif [ "$size" -lt 1024 ]; then
        echo "${size} B"
    elif [ "$size" -lt 1048576 ]; then
        printf "%.1f KB" "$(echo "scale=1; $size/1024" | bc)"
    elif [ "$size" -lt 1073741824 ]; then
        printf "%.1f MB" "$(echo "scale=1; $size/1048576" | bc)"
    else
        printf "%.2f GB" "$(echo "scale=2; $size/1073741824" | bc)"
    fi
}

# Delete files
delete_files() {
    local dir=$1
    local total_files=$2

    # Check if directory exists
    if [ ! -d "$dir" ]; then
        error "Directory not found: $dir"
        return 1
    fi

    if [ "$total_files" -eq 0 ]; then
        dim "Empty"
        return 0
    fi

    local deleted=0
    local failed=0

    # Disable exit on error for this function
    set +e

    if [ "$KEEP_GITKEEP" = true ]; then
        while IFS= read -r -d '' file; do
            if $SUDO_CMD rm "$file" 2>/dev/null; then
                ((deleted++)) || true
            else
                ((failed++)) || true
            fi
            progress_bar $deleted $total_files || true
        done < <($SUDO_CMD find "$dir" -type f ! -name '.gitkeep' ! -name '.gitignore' -print0 2>/dev/null || true)
    else
        while IFS= read -r -d '' file; do
            if $SUDO_CMD rm "$file" 2>/dev/null; then
                ((deleted++)) || true
            else
                ((failed++)) || true
            fi
            progress_bar $deleted $total_files || true
        done < <($SUDO_CMD find "$dir" -type f ! -name '.gitignore' -print0 2>/dev/null || true)
    fi

    # Re-enable exit on error
    set -e

    printf "\n"
    if [ "$failed" -gt 0 ]; then
        warn "$deleted deleted, $failed failed"
    else
        success "$deleted files deleted"
    fi
}

# Remove empty directories
remove_empty_dirs() {
    local dir=$1
    $SUDO_CMD find "$dir" -type d -empty -delete 2>/dev/null || true
}

# ============================================================================
# MAIN
# ============================================================================

clear
printf "\n"
printf "  ${BOLD}Project Cleanup${NC}\n"
printf "  ${DIM}───────────────${NC}\n\n"

# Mode indicators
if [ "$USE_SUDO" = true ]; then
    dim "Running with sudo"
    printf "\n"
fi

if [ "$DRY_RUN" = true ]; then
    printf "  ${YELLOW}┌────────────────────────────────┐${NC}\n"
    printf "  ${YELLOW}│${NC}  ${BOLD}DRY RUN${NC} - No files deleted   ${YELLOW}│${NC}\n"
    printf "  ${YELLOW}└────────────────────────────────┘${NC}\n\n"
fi

# Scan directories
printf "  ${BOLD}Scanning${NC}\n"
printf "  ${DIM}────────${NC}\n"

declare -A FILE_COUNTS
declare -A DIR_SIZES
TOTAL_FILES=0
TOTAL_SIZE_BYTES=0

for name in "${!CLEAN_DIRS[@]}"; do
    dir="${CLEAN_DIRS[$name]}"

    if [ ! -d "$dir" ]; then
        FILE_COUNTS[$name]=0
        DIR_SIZES[$name]=0
        warn "$name/ not found"
        continue
    fi

    count=$(count_files "$dir")
    bytes=$(get_size_bytes "$dir")

    FILE_COUNTS[$name]=$count
    DIR_SIZES[$name]=$bytes
    TOTAL_FILES=$((TOTAL_FILES + count))
    TOTAL_SIZE_BYTES=$((TOTAL_SIZE_BYTES + bytes))

    printf "  ${ARROW} %-10s %5d files  %10s\n" "$name/" "$count" "$(format_size $bytes)"
done

printf "\n"
printf "  ${DIM}────────────────────────────────────${NC}\n"
printf "  ${BOLD}Total${NC}       %5d files  %10s\n" "$TOTAL_FILES" "$(format_size $TOTAL_SIZE_BYTES)"

# Hint about sudo
if [ "$TOTAL_FILES" -lt 50 ] && [ "$USE_SUDO" = false ]; then
    printf "\n"
    dim "Tip: If counts seem low, try --sudo"
fi

# Exit if nothing to delete
if [ "$TOTAL_FILES" -eq 0 ]; then
    printf "\n"
    success "Already clean"
    printf "\n"
    exit 0
fi

# Confirmation
if [ "$FORCE" = false ] && [ "$DRY_RUN" = false ]; then
    printf "\n"
    warn "This will delete $TOTAL_FILES files ($(format_size $TOTAL_SIZE_BYTES))"
    printf "\n"
    read -p "  Continue? (Y/n): " -n 1 -r
    echo

    if [[ $REPLY =~ ^[Nn]$ ]]; then
        dim "Cancelled"
        printf "\n"
        exit 0
    fi
fi

# Dry run - show files
if [ "$DRY_RUN" = true ]; then
    printf "\n"
    printf "  ${BOLD}Would Delete${NC}\n"
    printf "  ${DIM}────────────${NC}\n"

    for name in "${!CLEAN_DIRS[@]}"; do
        dir="${CLEAN_DIRS[$name]}"
        count=${FILE_COUNTS[$name]}

        if [ "$count" -eq 0 ]; then
            continue
        fi

        printf "\n  ${BOLD}$name/${NC} ($count files)\n"

        if [ "$KEEP_GITKEEP" = true ]; then
            $SUDO_CMD find "$dir" -type f ! -name '.gitkeep' ! -name '.gitignore' 2>/dev/null | head -5 | while read -r file; do
                dim "  ${file#$dir/}"
            done
        else
            $SUDO_CMD find "$dir" -type f ! -name '.gitignore' 2>/dev/null | head -5 | while read -r file; do
                dim "  ${file#$dir/}"
            done
        fi

        if [ "$count" -gt 5 ]; then
            dim "  ...and $((count - 5)) more"
        fi
    done

    printf "\n"
    dim "No files were deleted (dry run)"
    printf "\n"
    exit 0
fi

# Delete files
printf "\n"
printf "  ${BOLD}Cleaning${NC}\n"
printf "  ${DIM}────────${NC}\n"

for name in "${!CLEAN_DIRS[@]}"; do
    dir="${CLEAN_DIRS[$name]}"
    count=${FILE_COUNTS[$name]}

    printf "\n  ${BOLD}$name/${NC}\n"
    delete_files "$dir" "$count"
    remove_empty_dirs "$dir"
done

# Success banner
printf "\n\n"
printf "  ${GREEN}┌────────────────────────────────┐${NC}\n"
printf "  ${GREEN}│${NC}                                ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}   ${BOLD}${GREEN}✓ Cleanup Complete${NC}           ${GREEN}│${NC}\n"
printf "  ${GREEN}│${NC}                                ${GREEN}│${NC}\n"
printf "  ${GREEN}└────────────────────────────────┘${NC}\n"

printf "\n"
dim "Files deleted: $TOTAL_FILES"
dim "Space freed: $(format_size $TOTAL_SIZE_BYTES)"
printf "\n"
