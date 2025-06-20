# Apex Fusion Documentation Index

This directory contains all documentation for the Apex Fusion platform. 

## 📚 Available Documentation

### 🎯 Reputation System

| Document | Description | For |
|----------|-------------|-----|
| [Local Reputation System](../LOCAL_REPUTATION_SYSTEM.md) | Overview of the new local reputation system | Developers, Product Managers |
| [Scoring System - Detailed](SCORING_SYSTEM_DETAILED.md) | In-depth analysis of formulas, database, and processes | Developers, Data Scientists |

### 🔧 Commands & Tools

| Document | Description | For |
|----------|-------------|-----|
| [Custom Artisan Commands](ARTISAN_COMMANDS.md) | All custom artisan commands and their usage | Developers, DevOps, Support |

## 🚀 Quick Start

### For developers working on reputation system:
1. First read: [Local Reputation System](../LOCAL_REPUTATION_SYSTEM.md)
2. For details: [Scoring System - Detailed](SCORING_SYSTEM_DETAILED.md)
3. For commands: [Custom Artisan Commands](ARTISAN_COMMANDS.md)

### For troubleshooting:
1. Use commands from: [Custom Artisan Commands](ARTISAN_COMMANDS.md)
2. Problem analysis: [Scoring System - Detailed](SCORING_SYSTEM_DETAILED.md)

### For new team members:
1. Start with: [Local Reputation System](../LOCAL_REPUTATION_SYSTEM.md)
2. More details: [Scoring System - Detailed](SCORING_SYSTEM_DETAILED.md)
3. Practical commands: [Custom Artisan Commands](ARTISAN_COMMANDS.md)

## 🎯 Most Common Use Cases

### Scoring issues
```bash
# Analyze logs
php artisan reputation:analyze --user=123

# Check discrepancies
php artisan reputation:reconcile --user=123

# Clear cache
php artisan reputation:clear-cache
```

### Performance issues
```bash
# Check unsent logs
php artisan reputation:analyze --unsent

# Retry API sync
php artisan reputation:sync
```

### Development setup
```bash
# Generate API token
php artisan sanctum:generate-token --user=1 --abilities=manage-quests

# Analyze duplicates
php artisan reputation:analyze --duplicates
```

## 🔗 External Links

- [Laravel Artisan Console](https://laravel.com/docs/artisan)
- [Laravel Queues](https://laravel.com/docs/queues)
- [Laravel Caching](https://laravel.com/docs/cache)

## 📝 Documentation Maintenance

When adding new features or changing existing ones:

1. **New artisan command** → Add to [ARTISAN_COMMANDS.md](ARTISAN_COMMANDS.md)
2. **Scoring logic change** → Update [SCORING_SYSTEM_DETAILED.md](SCORING_SYSTEM_DETAILED.md)
3. **Architectural change** → Update [LOCAL_REPUTATION_SYSTEM.md](../LOCAL_REPUTATION_SYSTEM.md)

## 🤝 Contributing

When documenting:
- Use code examples
- Explain why, not just how
- Add troubleshooting sections
- Link related documentation
- Use clear headers and structures 