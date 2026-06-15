# ==============
# Stage 1: Dependencies
# ==============
FROM node:20-alpine AS deps
WORKDIR /app

# Copy package files first for better layer caching
COPY package*.json ./

# Install dependencies (use npm ci for deterministic builds)
RUN npm ci

# ==============
# Stage 2: Build
# ==============
FROM node:20-alpine AS builder
WORKDIR /app

# Copy dependencies from deps stage
COPY --from=deps /app/node_modules ./node_modules
COPY . .

# Run code quality checks (fail build if lint/format issues exist)
RUN npm run lint
RUN npm run format:check

# Build the application
RUN npm run build

# ==============
# Stage 3: Production
# ==============
FROM nginx:1.27-alpine AS production

# Copy built assets from builder stage
COPY --from=builder /app/dist /usr/share/nginx/html

# Copy nginx configuration
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Verify nginx configuration syntax
RUN nginx -t

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
  CMD wget --quiet --tries=1 --spider http://localhost/ || exit 1

CMD ["nginx", "-g", "daemon off;"]
