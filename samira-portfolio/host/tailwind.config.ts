import type { Config } from "tailwindcss";
import base from "../tailwind.config";

/** The PHP edition reuses the design system of the Next.js site; only the files scanned differ. */
const config: Config = {
  ...base,
  content: ["./host/**/*.php", "./host/assets/site.js"],
};

export default config;
