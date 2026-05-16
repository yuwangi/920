# ============================================
# 全栈 Dockerfile — UNKNOWN 后端 + Node.js 前端
# docker build -t app . && docker run -p 80:80 app
# ============================================

# Stage 1: 构建前端
FROM node:20-alpine AS frontend
WORKDIR /app
COPY frontend/package*.json ./
RUN npm config set registry https://registry.npmmirror.com && npm install
COPY frontend/ .
RUN npm run build

# Stage 2: 最终镜像
FROM nginx:alpine
WORKDIR /app
COPY --from=frontend /app/dist /usr/share/nginx/html

# 后端代码也拷贝到容器中（供参考，实际运行需配置）
COPY backend/ /app/backend/

COPY frontend/nginx.conf /etc/nginx/conf.d/default.conf
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
