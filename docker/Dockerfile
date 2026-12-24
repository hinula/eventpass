FROM node:24-alpine
WORKDIR /app
COPY backend/package.json ./
RUN npm install --omit=dev
COPY backend ./backend
COPY frontend ./frontend
RUN mkdir data && chown node data
USER node
EXPOSE 3000
CMD ["node", "backend/server.js"]
