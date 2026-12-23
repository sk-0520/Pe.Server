import { Box, CssBaseline } from "@mui/material";
import { ThemeProvider } from "@mui/material/styles";
import { SnackbarProvider } from "notistack";
import type { ReactNode } from "react";
import type { JSX } from "react/jsx-runtime";
import * as dom from "../../core/dom";
import { isMobile } from "../../core/responsive";
import { useClientSize } from "../../hooks/useClientSize";
import { DefaultTheme } from "../../theme/DefaultTheme";
import { Contents } from "../default/Contents";
import { Footer } from "../default/Footer";
import { Navigator } from "../default/Navigator";
import { Title } from "../default/Title";

export interface DefaultPageProps {
	readonly children?: ReactNode;
}

export function DefaultPage(props: DefaultPageProps): JSX.Element {
	const { children } = props;
	const clientSize = useClientSize();
	const mobile = isMobile(clientSize);

	// スクリプト自体が DOMContentLoaded で実行されることを前提としている
	const rawTitleElement = dom.requireSelector("title");
	const rawTitle = rawTitleElement.dataset.title;
	const appEnvironmentElement = dom.requireElementById(
		"app-env",
		HTMLMetaElement,
	);
	if (!appEnvironmentElement.hasAttribute("content")) {
		throw new Error("Invalid app-env meta element");
	}
	const appEnvironment = appEnvironmentElement.content;
	if (appEnvironment !== "development" && appEnvironment !== "production") {
		throw new Error("Invalid app environment");
	}
	const isDevelopment = appEnvironment === "development";

	return (
		<ThemeProvider theme={DefaultTheme}>
			<SnackbarProvider>
				<CssBaseline />
				<Box
					sx={(theme) => ({
						minHeight: "100vh",
						display: "flex",
						flexDirection: "column",
						backgroundColor: theme.palette.layout.page,
						color: theme.palette.text.primary,
					})}
				>
					<Box
						component="header"
						sx={{
							position: mobile ? "relative" : "fixed",
							top: 0,
							left: 0,
							right: 0,
							height: mobile ? "40px" : "120px",
							flex: "0 0 auto",
							zIndex: 1100,
						}}
					>
						<Title
							title={rawTitle}
							isMobile={mobile}
							isDevelopment={isDevelopment}
						/>
						<Navigator isMobile={mobile} />
					</Box>
					<Contents isMobile={mobile}>{children}</Contents>
					<Footer isMobile={mobile} />
				</Box>
			</SnackbarProvider>
		</ThemeProvider>
	);
}
