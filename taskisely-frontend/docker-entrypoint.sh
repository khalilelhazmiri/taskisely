#!/bin/sh
set -e

echo "🚀 Starting Taskisely Frontend Setup..."

# Install npm dependencies if node_modules doesn't exist
if [ ! -d "node_modules" ]; then
    echo "📦 Installing npm dependencies..."
    npm install
else
    echo "✅ node_modules already exists, skipping npm install"
fi

echo "✅ Frontend setup complete!"

# Execute the main command
exec "$@"